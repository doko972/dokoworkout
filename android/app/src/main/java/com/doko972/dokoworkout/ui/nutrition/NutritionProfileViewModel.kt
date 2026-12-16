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
import com.doko972.dokoworkout.data.model.ActivityLevel
import com.doko972.dokoworkout.data.model.NutritionDay
import com.doko972.dokoworkout.data.model.NutritionGoal
import com.doko972.dokoworkout.data.model.NutritionProfile
import com.doko972.dokoworkout.data.model.NutritionSex
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.async
import kotlinx.coroutines.coroutineScope
import kotlinx.coroutines.launch
import java.time.LocalDate
import java.time.format.DateTimeFormatter
import java.time.format.ResolverStyle

data class NutritionProfileUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val day: NutritionDay? = null,      // objectif du jour (target null s'il manque le profil ou une pesée)
)

class NutritionProfileViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(NutritionProfileUiState())
        private set

    // Formulaire : date en 8 chiffres "01061981" (les barres sont seulement affichées), taille en texte, choix par défaut
    var birthDate by mutableStateOf("")
        private set
    var height by mutableStateOf("")
    var sex by mutableStateOf(NutritionSex.HOMME)
    var activity by mutableStateOf(ActivityLevel.SEDENTAIRE)
    var goal by mutableStateOf(NutritionGoal.MAINTIEN)

    var saving by mutableStateOf(false)
        private set
    var saveError by mutableStateOf<String?>(null)
        private set
    var saved by mutableStateOf(false)
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            try {
                // Les deux appels en même temps ; coroutineScope : une erreur n'arrête pas l'app
                val (profile, day) = coroutineScope {
                    val profile = async { repository.nutritionProfile() }
                    val day = async { repository.nutritionDay(LocalDate.now().toString()) }
                    profile.await() to day.await()
                }
                profile?.let(::fill)
                state = NutritionProfileUiState(loading = false, day = day)
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state = state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    // Chiffres seulement, 8 au plus (un « / » ou un espace collé est ignoré)
    fun changeBirthDate(text: String) {
        birthDate = text.filter(Char::isDigit).take(8)
    }

    // Profil déjà rempli : le formulaire le montre
    private fun fill(profile: NutritionProfile) {
        birthDate = LocalDate.parse(profile.birthDate).format(frenchDate)
        height = profile.heightCm.toString()
        sex = NutritionSex.entries.find { it.key == profile.sex } ?: sex
        activity = ActivityLevel.entries.find { it.key == profile.activityLevel } ?: activity
        goal = NutritionGoal.entries.find { it.key == profile.goal } ?: goal
    }

    fun save() {
        val date = runCatching { LocalDate.parse(birthDate, frenchDate) }.getOrNull()   // 31/02 refusé
        val heightCm = height.trim().toIntOrNull()
        if (date == null) {
            saveError = "Date de naissance au format JJ/MM/AAAA, par exemple 01/06/1981."
            return
        }
        if (heightCm == null) {
            saveError = "Indique ta taille en centimètres, par exemple 175."
            return
        }

        val profile = NutritionProfile(date.toString(), sex.key, heightCm, activity.key, goal.key)
        saveError = null
        saving = true
        saved = false
        viewModelScope.launch {
            try {
                repository.saveNutritionProfile(profile)   // réseau obligatoire ; le serveur vérifie les 18 ans
                state = state.copy(day = repository.nutritionDay(LocalDate.now().toString()))   // objectif recalculé avec le nouveau profil
                saved = true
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
        private val frenchDate = DateTimeFormatter.ofPattern("ddMMuuuu").withResolverStyle(ResolverStyle.STRICT)
        val Factory = viewModelFactory { initializer { NutritionProfileViewModel(repository()) } }
    }
}
