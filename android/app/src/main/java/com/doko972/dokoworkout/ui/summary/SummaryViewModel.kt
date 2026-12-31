package com.doko972.dokoworkout.ui.summary

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.ActiveSession
import com.doko972.dokoworkout.data.PendingLog
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.SessionStore
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.FinishWorkoutResponse
import com.doko972.dokoworkout.ui.repository
import com.doko972.dokoworkout.ui.sessionStore
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch
import java.time.LocalDate
import java.util.UUID

// Fin de séance en deux temps : relecture/correction des séries, puis bilan renvoyé par le serveur
class SummaryViewModel(private val repository: Repository, private val sessionStore: SessionStore) : ViewModel() {
    val session: ActiveSession? = sessionStore.current

    // Durée arrêtée à la dernière série (la correction des reps ne compte pas dans la séance,
    // ni le temps passé app fermée si l'écran de fin est rouvert plus tard)
    val durationSeconds: Int = session?.let { (((it.finishedAt ?: System.currentTimeMillis()) - it.startedAt) / 1000).toInt() } ?: 0

    var sending by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set
    var result by mutableStateOf<FinishWorkoutResponse?>(null)   // non null = séance enregistrée
        private set
    var savedOffline by mutableStateOf(false)   // vrai = back-office injoignable, séance gardée sur le téléphone
        private set

    // Identifiant créé une seule fois : « Réessayer » renvoie la même séance, jamais une copie
    private val clientId = UUID.randomUUID().toString()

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
                val log = PendingLog(
                    clientId = clientId,
                    workoutId = session.workout.id,
                    workoutName = session.workout.name,
                    performedOn = LocalDate.now().toString(),
                    durationSeconds = durationSeconds,
                    sets = session.sets.toList(),
                    feedback = session.feedback.toList(),
                )
                result = repository.finishWorkout(log)
                savedOffline = result == null
                sessionStore.clear()   // séance envoyée ou mise en attente : elle ne peut plus être reprise
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                error = e.toUserMessage()   // refusée par le serveur : la séance reste en mémoire, on peut corriger et réessayer
            } finally {
                sending = false
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { SummaryViewModel(repository(), sessionStore()) } }
    }
}
