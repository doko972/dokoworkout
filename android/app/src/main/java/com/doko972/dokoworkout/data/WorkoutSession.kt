package com.doko972.dokoworkout.data

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import com.doko972.dokoworkout.data.model.Workout
import com.doko972.dokoworkout.data.model.WorkoutLine
import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

// Série validée : envoyée telle quelle dans les "sets" de POST /api/workouts/{id}/logs
@Serializable
data class DoneSet(
    @SerialName("exercise_id") val exerciseId: Int,
    @SerialName("set_number") val setNumber: Int,
    @SerialName("reps_done") val repsDone: Int,
    @SerialName("load_kg") val loadKg: Double?,
)

// Séance en cours, gardée en mémoire tant que l'app tourne (équivalent de session.js).
// Les listes et compteurs "state" font se redessiner l'écran à chaque changement.
class ActiveSession(val workout: Workout) {
    val startedAt: Long = System.currentTimeMillis()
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

    fun setsDone(exerciseId: Int): List<DoneSet> = sets.filter { it.exerciseId == exerciseId }

    fun recordSet(repsDone: Int, loadKg: Double?) {
        val exerciseId = line.exercise.id
        sets.add(DoneSet(exerciseId, setsDone(exerciseId).size + 1, repsDone, loadKg))
    }

    fun nextExercise() {
        if (!isLastExercise) index++
    }

    // Correction sur l'écran de fin : remplace le nombre de répétitions d'une série
    fun correctReps(position: Int, repsDone: Int) {
        sets[position] = sets[position].copy(repsDone = repsDone.coerceAtLeast(0))
    }

    fun startRest(seconds: Int, thenNextExercise: Boolean) {
        restTotalSeconds = seconds
        restEndsAt = System.currentTimeMillis() + seconds * 1000L
        nextExerciseAfterRest = thenNextExercise
    }

    fun addRest(seconds: Int) {
        restEndsAt = restEndsAt?.plus(seconds * 1000L)
        restTotalSeconds += seconds
    }

    // Fin du repos (temps écoulé ou « Passer ») ; passe à l'exercice suivant si besoin
    fun endRest() {
        restEndsAt = null
        if (nextExerciseAfterRest) nextExercise()
    }
}

// Une seule séance en cours à la fois, partagée par les écrans Exercice et Fin de séance
class SessionStore {
    var current: ActiveSession? = null
        private set

    // Reprend la séance si c'est la même, sinon en démarre une nouvelle
    fun start(workout: Workout): ActiveSession {
        val session = current?.takeIf { it.workout.id == workout.id } ?: ActiveSession(workout)
        current = session
        return session
    }

    fun clear() {
        current = null
    }
}
