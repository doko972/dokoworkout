package com.doko972.dokoworkout.ui.maxes

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.MaxPerformance
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch

// Une ligne de l'écran : l'exercice, son max actuel et la saisie en cours (texte brut des champs)
data class MaxRow(
    val exerciseId: Int,
    val name: String,
    val currentMaxKg: Double?,
    val load: String = "",
    val reps: String = "",
)

data class MaxesUiState(
    val loading: Boolean = true,
    val saving: Boolean = false,
    val error: String? = null,
    val rows: List<MaxRow> = emptyList(),
)

class MaxesViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(MaxesUiState())
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                val rows = repository.maxes().map { MaxRow(it.exercise.id, it.exercise.name, it.oneRepMaxKg) }
                state.copy(loading = false, rows = rows)
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    fun onLoadChange(exerciseId: Int, value: String) = updateRow(exerciseId) { it.copy(load = value) }

    fun onRepsChange(exerciseId: Int, value: String) = updateRow(exerciseId) { it.copy(reps = value) }

    private fun updateRow(exerciseId: Int, change: (MaxRow) -> MaxRow) {
        state = state.copy(rows = state.rows.map { if (it.exerciseId == exerciseId) change(it) else it })
    }

    // Envoie seulement les lignes remplies (charge ET répétitions). Le serveur vérifie 1 à 10 répétitions.
    fun save(onSuccess: () -> Unit) {
        val performances = state.rows.mapNotNull { row ->
            val load = row.load.replace(',', '.').toDoubleOrNull()   // accepte "82,5" comme "82.5"
            val reps = row.reps.toIntOrNull()
            if (load != null && reps != null) MaxPerformance(row.exerciseId, load, reps) else null
        }
        if (performances.isEmpty()) {
            onSuccess()   // rien de saisi : équivaut à « Plus tard »
            return
        }

        state = state.copy(saving = true, error = null)
        viewModelScope.launch {
            try {
                repository.saveMaxes(performances)
                onSuccess()
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state = state.copy(saving = false, error = e.toUserMessage())
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { MaxesViewModel(repository()) } }
    }
}
