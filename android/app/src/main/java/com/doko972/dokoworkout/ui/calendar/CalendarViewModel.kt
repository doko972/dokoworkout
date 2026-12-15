package com.doko972.dokoworkout.ui.calendar

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch
import java.time.LocalDate
import java.time.YearMonth

data class CalendarUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val days: Set<LocalDate> = emptySet(),   // jours entraînés, séances en attente d'envoi comprises
    val goal: Int = 3,
) {
    val stats: WeekStats get() = weekStats(days, goal)
}

class CalendarViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(CalendarUiState())
        private set

    // Mois affiché, changé avec ‹ et ›
    var month by mutableStateOf(YearMonth.now())
        private set

    var goalError by mutableStateOf<String?>(null)
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                val calendar = repository.calendar()
                CalendarUiState(loading = false, days = trainedDays(repository, calendar.days), goal = calendar.weeklyGoal)
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    fun changeMonth(delta: Long) {
        month = month.plusMonths(delta)
    }

    // Objectif de séances par semaine (1 à 7), enregistré sur le back-office
    fun changeGoal(delta: Int) {
        val goal = (state.goal + delta).coerceIn(1, 7)
        if (goal == state.goal) return
        goalError = null
        viewModelScope.launch {
            try {
                state = state.copy(goal = repository.saveWeeklyGoal(goal).weeklyGoal)
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                goalError = e.toUserMessage()
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { CalendarViewModel(repository()) } }
    }
}

// Jours du back-office + jours des séances faites hors ligne, pas encore envoyées
suspend fun trainedDays(repository: Repository, serverDays: List<String>): Set<LocalDate> =
    (serverDays + repository.pendingLogs().map { it.performedOn }).map(LocalDate::parse).toSet()
