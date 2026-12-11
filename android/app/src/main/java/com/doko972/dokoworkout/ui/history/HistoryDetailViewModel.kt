package com.doko972.dokoworkout.ui.history

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.SavedStateHandle
import androidx.lifecycle.ViewModel
import androidx.lifecycle.createSavedStateHandle
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.WorkoutLog
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch

data class HistoryDetailUiState(val loading: Boolean = true, val error: String? = null, val log: WorkoutLog? = null)

class HistoryDetailViewModel(savedStateHandle: SavedStateHandle, private val repository: Repository) : ViewModel() {
    private val logId: Int = checkNotNull(savedStateHandle["logId"])

    var state by mutableStateOf(HistoryDetailUiState())
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                HistoryDetailUiState(loading = false, log = repository.historyDetail(logId))
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { HistoryDetailViewModel(createSavedStateHandle(), repository()) } }
    }
}
