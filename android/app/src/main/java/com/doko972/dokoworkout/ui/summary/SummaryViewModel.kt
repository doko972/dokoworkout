package com.doko972.dokoworkout.ui.summary

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.ActiveSession
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.SessionStore
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.FinishWorkoutResponse
import com.doko972.dokoworkout.ui.repository
import com.doko972.dokoworkout.ui.sessionStore
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch

// Fin de séance en deux temps : relecture/correction des séries, puis bilan renvoyé par le serveur
class SummaryViewModel(private val repository: Repository, private val sessionStore: SessionStore) : ViewModel() {
    val session: ActiveSession? = sessionStore.current

    // Durée figée à l'arrivée sur cet écran (la correction des reps ne compte pas dans la séance)
    val durationSeconds: Int = session?.let { ((System.currentTimeMillis() - it.startedAt) / 1000).toInt() } ?: 0

    var sending by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set
    var result by mutableStateOf<FinishWorkoutResponse?>(null)   // non null = séance enregistrée
        private set

    fun correctReps(position: Int, delta: Int) {
        val session = session ?: return
        session.correctReps(position, session.sets[position].repsDone + delta)
    }

    fun send() {
        val session = session ?: return
        sending = true
        error = null
        viewModelScope.launch {
            try {
                result = repository.finishWorkout(session.workout.id, durationSeconds, session.sets.toList())
                sessionStore.clear()   // séance envoyée : elle ne peut plus être reprise ni renvoyée
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                error = e.toUserMessage()   // la séance reste en mémoire : on peut réessayer
            } finally {
                sending = false
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { SummaryViewModel(repository(), sessionStore()) } }
    }
}
