package com.doko972.dokoworkout.ui.profile

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.PendingLog
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.SessionStore
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.ExerciseRecord
import com.doko972.dokoworkout.data.model.User
import com.doko972.dokoworkout.data.model.WorkoutLog
import com.doko972.dokoworkout.ui.repository
import com.doko972.dokoworkout.ui.sessionStore
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.async
import kotlinx.coroutines.coroutineScope
import kotlinx.coroutines.launch

data class ProfileUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val user: User? = null,
    val history: List<WorkoutLog> = emptyList(),   // 20 séances les plus récentes
    val records: List<ExerciseRecord> = emptyList(),
    val pending: List<PendingLog> = emptyList(),   // séances pas encore reçues par le back-office
    val pendingCardio: Int = 0,                    // idem pour le cardio (détail dans Coach tapis)
)

class ProfileViewModel(private val repository: Repository, private val sessionStore: SessionStore) : ViewModel() {
    var state by mutableStateOf(ProfileUiState())
        private set

    val beeps = repository.beeps

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                // coroutineScope : si un appel échoue (hors ligne sans copie locale), l'erreur arrive
                // dans le catch ci-dessous au lieu de faire planter l'app
                coroutineScope {
                    val user = async { repository.me() }
                    val history = async { repository.history() }
                    val records = async { repository.records() }
                    ProfileUiState(
                        loading = false,
                        user = user.await(),
                        history = history.await(),
                        records = records.await(),
                        pending = repository.pendingLogs().reversed(),   // la plus récente en premier, comme l'historique
                        pendingCardio = repository.pendingCardio().size,
                    )
                }
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    fun setBeeps(enabled: Boolean) {
        viewModelScope.launch { repository.saveBeeps(enabled) }
    }

    fun logout(onDone: () -> Unit) {
        viewModelScope.launch {
            repository.logout()
            sessionStore.clear()   // une séance commencée ne passe pas au compte suivant
            onDone()
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { ProfileViewModel(repository(), sessionStore()) } }
    }
}
