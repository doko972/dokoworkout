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
import com.doko972.dokoworkout.data.model.MealEntry
import com.doko972.dokoworkout.data.model.MealEntryChange
import com.doko972.dokoworkout.data.model.NutritionDay
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch
import java.time.LocalDate

data class NutritionUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val day: NutritionDay? = null,
)

// Onglet Nutrition : un jour du journal, et la correction d'une ligne
class NutritionViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(NutritionUiState())
        private set

    // Jour affiché : aujourd'hui au départ, flèches pour changer (repas prévus jusqu'à 7 jours d'avance)
    var date by mutableStateOf(LocalDate.now())
        private set
    val canGoNext get() = date.isBefore(LocalDate.now().plusDays(MAX_DAYS_AHEAD))

    // Jour à venir : on prévoit (les quantités sont des prévisions, rien n'est encore mangé)
    val isFuture get() = date.isAfter(LocalDate.now())

    // Ligne en cours de correction (fenêtre ouverte) : quantité tapée et repas choisi
    var editing by mutableStateOf<MealEntry?>(null)
        private set
    var editQuantity by mutableStateOf("")
    var editMeal by mutableStateOf("")
    var saving by mutableStateOf(false)
        private set
    var saveError by mutableStateOf<String?>(null)
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        val day = date.toString()
        viewModelScope.launch {
            state = try {
                NutritionUiState(loading = false, day = repository.nutritionDay(day))
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    fun previousDay() {
        date = date.minusDays(1)
        load()
    }

    fun nextDay() {
        if (!canGoNext) return
        date = date.plusDays(1)
        load()
    }

    // Jour à venir : on corrige la quantité prévue ; sinon la quantité mangée (la prévue par défaut)
    fun edit(entry: MealEntry) {
        editing = entry
        val grams = if (isFuture) entry.plannedG else entry.quantityG?.takeIf { it > 0 } ?: entry.plannedG
        editQuantity = grams?.let(::formatNumber).orEmpty()
        editMeal = entry.meal
        saveError = null
    }

    fun closeEdit() {
        editing = null
    }

    fun saveEdit() {
        val entry = editing ?: return
        val quantity = parseQuantity(editQuantity)
        if (quantity == null) {
            saveError = "Quantité en grammes, entre 1 et 5000."
            return
        }
        val change = if (isFuture) {
            MealEntryChange(editMeal, quantityG = null, plannedG = quantity)
        } else {
            MealEntryChange(editMeal, quantityG = quantity, plannedG = entry.plannedG)
        }
        send { repository.updateMealEntry(entry.id, change) }
    }

    // Ligne prévue, le jour venu : « Mangé » reprend la quantité prévue, « Pas mangé » met 0 g
    fun confirm(entry: MealEntry, eaten: Boolean) {
        val quantity = if (eaten) entry.plannedG else 0.0
        send { repository.updateMealEntry(entry.id, MealEntryChange(entry.meal, quantity, entry.plannedG)) }
    }

    // « Tout mangé » : confirme toutes les lignes en attente d'un repas, chacune avec sa quantité prévue.
    // Si le réseau coupe en route, il suffit d'appuyer à nouveau : renvoyer une ligne ne change rien.
    fun confirmAll(pending: List<MealEntry>) {
        send {
            pending.forEach { entry ->
                repository.updateMealEntry(entry.id, MealEntryChange(entry.meal, entry.plannedG, entry.plannedG))
            }
        }
    }

    fun deleteEdit() {
        val entry = editing ?: return
        send { repository.deleteMealEntry(entry.id) }
    }

    // Envoi au back-office (réseau obligatoire), puis le jour est relu (totaux recalculés par le serveur)
    private fun send(action: suspend () -> Unit) {
        saving = true
        saveError = null
        viewModelScope.launch {
            try {
                action()
                editing = null
                state = state.copy(day = repository.nutritionDay(date.toString()))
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
        const val MAX_DAYS_AHEAD = 7L
        val Factory = viewModelFactory { initializer { NutritionViewModel(repository()) } }
    }
}

// "150" ou "37,5" -> grammes ; null si vide, illisible ou hors de 1 à 5000 g (règle du serveur)
fun parseQuantity(text: String): Double? =
    text.trim().replace(',', '.').toDoubleOrNull()?.takeIf { it in 1.0..5000.0 }
