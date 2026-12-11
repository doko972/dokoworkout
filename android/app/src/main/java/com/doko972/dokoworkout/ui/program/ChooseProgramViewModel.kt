package com.doko972.dokoworkout.ui.program

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.Program
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch

data class ChooseProgramUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val templates: List<Program> = emptyList(),
    val choosingId: Int? = null,   // modèle en cours d'envoi (bouton désactivé)
)

class ChooseProgramViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(ChooseProgramUiState())
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                state.copy(loading = false, templates = repository.programTemplates())
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    fun choose(templateId: Int, onSuccess: () -> Unit) {
        state = state.copy(choosingId = templateId, error = null)
        viewModelScope.launch {
            try {
                repository.chooseProgram(templateId)
                onSuccess()
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state = state.copy(choosingId = null, error = e.toUserMessage())
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { ChooseProgramViewModel(repository()) } }
    }
}
