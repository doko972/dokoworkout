package com.doko972.dokoworkout.ui.register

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

data class RegisterUiState(
    val name: String = "",
    val email: String = "",
    val password: String = "",
    val passwordConfirmation: String = "",
    val loading: Boolean = false,
    val error: String? = null,
)

// Les règles (e-mail unique, 8 caractères minimum, confirmation) sont vérifiées par Laravel :
// l'écran affiche simplement le message renvoyé
class RegisterViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(RegisterUiState())
        private set

    fun onNameChange(value: String) { state = state.copy(name = value) }

    fun onEmailChange(value: String) { state = state.copy(email = value) }

    fun onPasswordChange(value: String) { state = state.copy(password = value) }

    fun onPasswordConfirmationChange(value: String) { state = state.copy(passwordConfirmation = value) }

    fun register(onSuccess: () -> Unit) {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            try {
                repository.register(state.name.trim(), state.email.trim(), state.password, state.passwordConfirmation)
                onSuccess()
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                state = state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { RegisterViewModel(repository()) } }
    }
}
