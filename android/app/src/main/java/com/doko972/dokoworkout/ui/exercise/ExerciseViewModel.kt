package com.doko972.dokoworkout.ui.exercise

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.ActiveSession
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.SessionStore
import com.doko972.dokoworkout.ui.repository
import com.doko972.dokoworkout.ui.sessionStore

private const val LOAD_STEP = 0.5   // pas du bouton − / + de la charge, en kg
const val EXTRA_REST_SECONDS = 15   // bouton « +15 s » du repos

// Saisie de l'exercice en cours. Les séries validées sont rangées dans la séance en mémoire.
class ExerciseViewModel(sessionStore: SessionStore, repository: Repository) : ViewModel() {
    val beeps = repository.beeps   // réglage du Profil

    // Séance en cours (rechargée depuis le téléphone si l'app a été fermée) ; null s'il n'y en a pas
    val session: ActiveSession? = sessionStore.current

    var reps by mutableIntStateOf(0)
        private set
    var load by mutableStateOf<Double?>(null)   // null = exercice sans charge (ou au poids du corps)
        private set

    init {
        resetInputs()
    }

    // Valeurs de départ des − / + : la série précédente si elle existe, sinon l'objectif
    private fun resetInputs() {
        val session = session ?: return
        val line = session.line
        val previous = session.setsDone(line.exercise.id).lastOrNull()
        reps = previous?.repsDone ?: line.target.value
        load = previous?.loadKg ?: line.target.loadKg
    }

    fun changeReps(delta: Int) { reps = (reps + delta).coerceAtLeast(0) }

    fun changeLoad(delta: Int) { load = load?.let { (it + delta * LOAD_STEP).coerceAtLeast(0.0) } }

    // Enregistre la série ; la séance lance le repos, enchaîne le superset ou signale qu'elle est finie
    fun validateSet(onWorkoutDone: () -> Unit) {
        val session = session ?: return
        val workoutDone = session.recordSet(reps, load)
        if (workoutDone) finish(onWorkoutDone) else resetInputs()   // superset : objectif de l'exercice enchaîné
    }

    // Check décoché : la série est retirée, ses valeurs reviennent dans les − / +
    fun undoSet() {
        val undone = session?.undoSet() ?: return
        reps = undone.repsDone
        load = undone.loadKg
    }

    // Séance finie : l'heure de fin est enregistrée avant d'ouvrir l'écran de fin
    fun finish(onDone: () -> Unit) {
        session?.finish()
        onDone()
    }

    fun addRest() { session?.addRest(EXTRA_REST_SECONDS) }

    fun endRest() {
        session?.endRest()
        resetInputs()   // nouvel exercice : on repart de son objectif
    }

    fun nextExercise() {
        session?.goToFollowing()
        resetInputs()
    }

    companion object {
        val Factory = viewModelFactory { initializer { ExerciseViewModel(sessionStore(), repository()) } }
    }
}
