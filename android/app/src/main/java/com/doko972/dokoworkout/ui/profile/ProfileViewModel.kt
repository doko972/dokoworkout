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
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.ExerciseRecord
import com.doko972.dokoworkout.data.model.User
import com.doko972.dokoworkout.data.model.WorkoutLog
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.async
import kotlinx.coroutines.launch

data class ProfileUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val user: User? = null,
    val history: List<WorkoutLog> = emptyList(),   // 20 séances les plus récentes
    val records: List<ExerciseRecord> = emptyList(),
    val pending: List<PendingLog> = emptyList(),   // séances pas encore reçues par le back-office
)

class ProfileViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(ProfileUiState())
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                val user = async { repository.me() }
                val history = async { repository.history() }
                val records = async { repository.records() }
                ProfileUiState(
                    loading = false,
                    user = user.await(),
                    history = history.await(),
                    records = records.await(),
                    pending = repository.pendingLogs().reversed(),   // la plus récente en premier, comme l'historique
                )
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    fun logout(onDone: () -> Unit) {
        viewModelScope.launch {
            repository.logout()
            onDone()
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { ProfileViewModel(repository()) } }
    }
}
