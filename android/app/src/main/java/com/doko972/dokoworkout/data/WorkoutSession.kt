package com.doko972.dokoworkout.data

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.setValue
import com.doko972.dokoworkout.data.model.Workout
import com.doko972.dokoworkout.data.model.WorkoutLine

// Série validée : même forme que les "sets" envoyés à POST /api/workouts/{id}/logs
data class DoneSet(val exerciseId: Int, val setNumber: Int, val repsDone: Int, val loadKg: Double?)

// Séance en cours, gardée en mémoire tant que l'app tourne (équivalent de session.js).
// Les listes et compteurs "state" font se redessiner l'écran à chaque changement.
class ActiveSession(val workout: Workout) {
    val startedAt: Long = System.currentTimeMillis()
    val sets = mutableStateListOf<DoneSet>()
    var index by mutableIntStateOf(0)   // exercice affiché : 0 = le premier
        private set

    val line: WorkoutLine get() = workout.lines[index]
    val isLastExercise: Boolean get() = index == workout.lines.lastIndex

    fun setsDone(exerciseId: Int): List<DoneSet> = sets.filter { it.exerciseId == exerciseId }

    fun recordSet(repsDone: Int, loadKg: Double?) {
        val exerciseId = line.exercise.id
        sets.add(DoneSet(exerciseId, setsDone(exerciseId).size + 1, repsDone, loadKg))
    }

    fun nextExercise() {
        if (!isLastExercise) index++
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
