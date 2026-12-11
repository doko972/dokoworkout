package com.doko972.dokoworkout.ui.skills

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.Skill
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch

data class SkillsUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val skills: List<Skill> = emptyList(),
    val openedId: Int? = null,   // skill dont l'échelle est dépliée
)

class SkillsViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(SkillsUiState())
        private set

    init {
        load()
    }

    fun load() {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            state = try {
                state.copy(loading = false, skills = repository.skills())
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    // Un appui ouvre l'échelle du skill, un second la referme
    fun toggle(skillId: Int) {
        state = state.copy(openedId = if (state.openedId == skillId) null else skillId)
    }

    companion object {
        val Factory = viewModelFactory { initializer { SkillsViewModel(repository()) } }
    }
}
