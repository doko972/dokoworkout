package com.doko972.dokoworkout.data

import android.content.Context
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import com.doko972.dokoworkout.data.model.Workout
import com.doko972.dokoworkout.data.model.WorkoutLine
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.asCoroutineDispatcher
import kotlinx.coroutines.launch
import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable
import kotlinx.serialization.json.Json
import java.io.File
import java.util.concurrent.Executors

// Série validée : envoyée telle quelle dans les "sets" de POST /api/workouts/{id}/logs
@Serializable
data class DoneSet(
    @SerialName("exercise_id") val exerciseId: Int,
    @SerialName("set_number") val setNumber: Int,
    @SerialName("reps_done") val repsDone: Int,
    @SerialName("load_kg") val loadKg: Double?,
)

// Photo de la séance en cours, enregistrée sur le téléphone (files/active-session.json)
@Serializable
data class SavedSession(
    val workout: Workout,
    val startedAt: Long,
    val sets: List<DoneSet>,
    val index: Int,
    val restEndsAt: Long?,
    val restTotalSeconds: Int,
    val nextExerciseAfterRest: Boolean,
    val finishedAt: Long? = null,   // null : séance pas encore finie (anciens fichiers compris)
)

// Séance en cours (équivalent de session.js). Les listes et compteurs "state" font se redessiner
// l'écran à chaque changement ; onChange est appelé après chaque modification pour l'enregistrer.
class ActiveSession(
    val workout: Workout,
    val startedAt: Long = System.currentTimeMillis(),
    private val onChange: () -> Unit = {},
) {
    val sets = mutableStateListOf<DoneSet>()
    var index by mutableIntStateOf(0)   // exercice affiché : 0 = le premier
        private set

    val line: WorkoutLine get() = workout.lines[index]
    val nextLine: WorkoutLine? get() = workout.lines.getOrNull(index + 1)
    val isLastExercise: Boolean get() = index == workout.lines.lastIndex

    // Repos en cours : heure de fin (null = pas de repos). Comme timer.js, le temps restant se calcule
    // à partir de l'heure de fin : il reste juste même si le téléphone met l'app en pause.
    var restEndsAt by mutableStateOf<Long?>(null)
        private set
    var restTotalSeconds by mutableIntStateOf(0)
        private set
    var nextExerciseAfterRest = false   // vrai si la série validée était la dernière de l'exercice
        private set

    // Heure de la dernière série : la durée de la séance s'arrête là, même si l'écran de fin
    // n'est rouvert que plus tard (app fermée entre-temps). null = séance en cours.
    var finishedAt by mutableStateOf<Long?>(null)
        private set

    fun finish() {
        if (finishedAt == null) finishedAt = System.currentTimeMillis()
        onChange()
    }

    fun setsDone(exerciseId: Int): List<DoneSet> = sets.filter { it.exerciseId == exerciseId }

    fun recordSet(repsDone: Int, loadKg: Double?) {
        val exerciseId = line.exercise.id
        sets.add(DoneSet(exerciseId, setsDone(exerciseId).size + 1, repsDone, loadKg))
        onChange()
    }

    fun nextExercise() {
        if (!isLastExercise) index++
        onChange()
    }

    // Correction sur l'écran de fin : remplace le nombre de répétitions d'une série
    fun correctReps(position: Int, repsDone: Int) {
        sets[position] = sets[position].copy(repsDone = repsDone.coerceAtLeast(0))
        onChange()
    }

    fun startRest(seconds: Int, thenNextExercise: Boolean) {
        restTotalSeconds = seconds
        restEndsAt = System.currentTimeMillis() + seconds * 1000L
        nextExerciseAfterRest = thenNextExercise
        onChange()
    }

    fun addRest(seconds: Int) {
        restEndsAt = restEndsAt?.plus(seconds * 1000L)
        restTotalSeconds += seconds
        onChange()
    }

    // Fin du repos (temps écoulé ou « Passer ») ; passe à l'exercice suivant si besoin
    fun endRest() {
        restEndsAt = null
        if (nextExerciseAfterRest) nextExercise() else onChange()
    }

    fun snapshot() = SavedSession(workout, startedAt, sets.toList(), index, restEndsAt, restTotalSeconds, nextExerciseAfterRest, finishedAt)

    // Remet la séance dans l'état enregistré (après une fermeture de l'app)
    fun restore(saved: SavedSession) {
        sets.addAll(saved.sets)
        index = saved.index
        restEndsAt = saved.restEndsAt
        restTotalSeconds = saved.restTotalSeconds
        nextExerciseAfterRest = saved.nextExerciseAfterRest
        finishedAt = saved.finishedAt
    }
}

// Une seule séance en cours à la fois, partagée par les écrans Exercice et Fin de séance.
// Elle est enregistrée sur le téléphone à chaque série : si Android ferme l'app (appel, batterie,
// app balayée), on la retrouve à la réouverture.
class SessionStore(context: Context, private val json: Json) {
    private val file = File(context.filesDir, "active-session.json")

    // Écritures une par une, dans l'ordre, sur un fil dédié (hors du fil de l'interface)
    private val writer = CoroutineScope(SupervisorJob() + Executors.newSingleThreadExecutor().asCoroutineDispatcher())

    // State Compose : l'Accueil affiche ou cache la carte « Séance en cours » automatiquement
    var current by mutableStateOf(load())
        private set

    // Reprend la séance si c'est la même, sinon en démarre une nouvelle
    fun start(workout: Workout): ActiveSession {
        val session = current?.takeIf { it.workout.id == workout.id } ?: newSession(workout)
        current = session
        save()
        return session
    }

    fun clear() {
        current = null
        writer.launch { file.delete() }
    }

    private fun newSession(workout: Workout, startedAt: Long = System.currentTimeMillis()) =
        ActiveSession(workout, startedAt, onChange = ::save)

    // La photo est prise tout de suite, l'écriture du fichier se fait ensuite en arrière-plan
    private fun save() {
        val saved = current?.snapshot() ?: return
        writer.launch {
            val tmp = File(file.parentFile, "active-session.tmp")
            tmp.writeText(json.encodeToString(SavedSession.serializer(), saved))
            tmp.renameTo(file)
        }
    }

    // Lecture au lancement de l'app (fichier minuscule). Une séance commencée il y a plus de 12 h est oubliée,
    // ainsi qu'une séance sans exercice à l'endroit enregistré : l'afficher ferait planter l'app au lancement.
    private fun load(): ActiveSession? {
        if (!file.exists()) return null
        val saved = runCatching { json.decodeFromString(SavedSession.serializer(), file.readText()) }.getOrNull()
        if (saved == null || System.currentTimeMillis() - saved.startedAt > MAX_AGE_MS || saved.index !in saved.workout.lines.indices) {
            file.delete()
            return null
        }
        return newSession(saved.workout, saved.startedAt).apply { restore(saved) }
    }

    private companion object {
        const val MAX_AGE_MS = 12 * 60 * 60 * 1000L
    }
}
