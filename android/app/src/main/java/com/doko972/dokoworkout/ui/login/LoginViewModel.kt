package com.doko972.dokoworkout.ui.login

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

// Tout ce que l'écran affiche
data class LoginUiState(
    val email: String = "",
    val password: String = "",
    val loading: Boolean = false,
    val error: String? = null,
)

// Garde la saisie (même si le téléphone pivote) et fait l'appel de connexion
class LoginViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(LoginUiState())
        private set

    fun onEmailChange(value: String) { state = state.copy(email = value) }

    fun onPasswordChange(value: String) { state = state.copy(password = value) }

    fun login(onSuccess: () -> Unit) {
        state = state.copy(loading = true, error = null)
        viewModelScope.launch {
            try {
                repository.login(state.email.trim(), state.password)
                onSuccess()
            } catch (e: CancellationException) {
                throw e   // l'écran a été quitté : on laisse la coroutine s'arrêter
            } catch (e: Exception) {
                state = state.copy(loading = false, error = e.toUserMessage())
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { LoginViewModel(repository()) } }
    }
}
