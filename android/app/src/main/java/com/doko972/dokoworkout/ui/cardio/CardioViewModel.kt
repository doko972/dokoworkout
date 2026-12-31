package com.doko972.dokoworkout.ui.cardio

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.Cardio
import com.doko972.dokoworkout.data.model.CardioProtocol
import com.doko972.dokoworkout.data.model.NewCardioLog
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch
import java.time.LocalDate
import java.util.UUID

data class CardioUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val cardio: Cardio? = null,
    val pending: List<NewCardioLog> = emptyList(),   // pas encore reçus par le back-office, le plus récent en premier
)

// Coach tapis : choix du protocole et historique
class CardioViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(CardioUiState())
        private set
    var saving by mutableStateOf(false)
        private set
    var saveError by mutableStateOf<String?>(null)
        private set

    fun load() {
        viewModelScope.launch { refresh() }
    }

    // Protocole fait sans le chrono (« Noter comme terminé »)
    fun markDone(protocol: CardioProtocol) {
        saving = true
        saveError = null
        viewModelScope.launch {
            try {
                repository.saveCardio(NewCardioLog(UUID.randomUUID().toString(), protocol.key, LocalDate.now().toString(), protocol.seconds))
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                saveError = e.toUserMessage()
            } finally {
                saving = false
            }
            refresh()
        }
    }

    private suspend fun refresh() {
        state = try {
            CardioUiState(loading = false, cardio = repository.cardio(), pending = repository.pendingCardio().reversed())
        } catch (e: CancellationException) {
            throw e
        } catch (e: Exception) {
            state.copy(loading = false, error = e.toUserMessage())
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { CardioViewModel(repository()) } }
    }
}
