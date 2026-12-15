package com.doko972.dokoworkout.ui.body

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.BodyMeasurement
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch
import java.time.LocalDate

// Les 5 valeurs suivies : libellé, unité et lecture dans une mesure
enum class BodyMetric(val label: String, val unit: String, val read: (BodyMeasurement) -> Double?) {
    WEIGHT("Poids", "kg", { it.weightKg }),
    WAIST("Tour de taille", "cm", { it.waistCm }),
    CHEST("Poitrine", "cm", { it.chestCm }),
    ARM("Bras", "cm", { it.armCm }),
    THIGH("Cuisse", "cm", { it.thighCm }),
}

data class BodyUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val measurements: List<BodyMeasurement> = emptyList(),   // de la plus ancienne à la plus récente
)

class BodyViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(BodyUiState())
        private set

    // Formulaire : la date et le texte saisi pour chaque valeur ("82,4", vide = non mesuré)
    var date by mutableStateOf(LocalDate.now().toString())
        private set
    var inputs by mutableStateOf(BodyMetric.entries.associateWith { "" })
        private set
    var saving by mutableStateOf(false)
        private set
    var saveError by mutableStateOf<String?>(null)
        private set

    // Valeur affichée sur la courbe
    var metric by mutableStateOf(BodyMetric.WEIGHT)

    // Mesure déjà enregistrée à la date du formulaire (bouton « Supprimer »)
    val existing: BodyMeasurement? get() = state.measurements.find { it.measuredOn == date }

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                BodyUiState(loading = false, measurements = repository.bodyMeasurements())
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
            // Mesure du jour déjà faite : le formulaire la montre, pour la corriger
            existing?.let(::edit)
        }
    }

    fun changeInput(metric: BodyMetric, text: String) {
        inputs = inputs + (metric to text)
    }

    // Remplit le formulaire avec une mesure de la liste, pour la corriger ou la supprimer
    fun edit(measurement: BodyMeasurement) {
        date = measurement.measuredOn
        inputs = BodyMetric.entries.associateWith { m -> m.read(measurement)?.let(::formatNumber).orEmpty() }
        saveError = null
    }

    // Retour à une mesure vide pour aujourd'hui
    fun newMeasurement() {
        date = LocalDate.now().toString()
        inputs = BodyMetric.entries.associateWith { "" }
        saveError = null
    }

    fun save() {
        // "82,4" ou "82.4" -> 82.4 ; vide ou illisible -> non mesuré
        val values = inputs.mapValues { (_, text) -> text.trim().replace(',', '.').toDoubleOrNull() }
        val measurement = BodyMeasurement(
            measuredOn = date,
            weightKg = values[BodyMetric.WEIGHT],
            waistCm = values[BodyMetric.WAIST],
            chestCm = values[BodyMetric.CHEST],
            armCm = values[BodyMetric.ARM],
            thighCm = values[BodyMetric.THIGH],
        )
        send { repository.saveBodyMeasurement(measurement) }
    }

    fun delete() {
        val id = existing?.id ?: return
        send {
            repository.deleteBodyMeasurement(id)
            newMeasurement()
        }
    }

    // Envoi au back-office (réseau obligatoire), puis liste rechargée
    private fun send(action: suspend () -> Unit) {
        saving = true
        saveError = null
        viewModelScope.launch {
            try {
                action()
                state = state.copy(measurements = repository.bodyMeasurements())
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                saveError = e.toUserMessage()
            } finally {
                saving = false
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { BodyViewModel(repository()) } }
    }
}
