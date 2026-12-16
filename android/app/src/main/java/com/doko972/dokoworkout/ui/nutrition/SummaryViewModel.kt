package com.doko972.dokoworkout.ui.nutrition

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.NutritionSummary
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch

data class SummaryUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val summary: NutritionSummary? = null,
)

// Bilan des 14 derniers jours : tout est calculé par le serveur, l'écran ne fait qu'afficher
class SummaryViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(SummaryUiState())
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                SummaryUiState(loading = false, summary = repository.nutritionSummary(DAYS))
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    companion object {
        const val DAYS = 14
        val Factory = viewModelFactory { initializer { SummaryViewModel(repository()) } }
    }
}
