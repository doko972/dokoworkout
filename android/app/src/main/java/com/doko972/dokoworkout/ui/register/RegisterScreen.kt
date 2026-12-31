package com.doko972.dokoworkout.ui.register

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.R
import com.doko972.dokoworkout.ui.components.AuthField
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.Title

// Écran Inscription, d'après register.js de la maquette
@Composable
fun RegisterScreen(
    onRegistered: () -> Unit,
    onGoToLogin: () -> Unit,
    viewModel: RegisterViewModel = viewModel(factory = RegisterViewModel.Factory),
) {
    val state = viewModel.state

    Column(
        modifier = Modifier
            .fillMaxSize()
            .imePadding()
            .verticalScroll(rememberScrollState())
            .padding(24.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Text(stringResource(R.string.app_name), style = MaterialTheme.typography.headlineLarge)
        Title("Inscription")

        AuthField("Nom", state.name, viewModel::onNameChange)
        AuthField("E-mail", state.email, viewModel::onEmailChange, KeyboardType.Email)
        AuthField("Mot de passe (8 caractères minimum)", state.password, viewModel::onPasswordChange, KeyboardType.Password)
        AuthField("Confirmer le mot de passe", state.passwordConfirmation, viewModel::onPasswordConfirmationChange, KeyboardType.Password)
        ErrorText(state.error)

        PrimaryButton(
            text = if (state.loading) "Création…" else "Créer mon compte",
            onClick = { viewModel.register(onSuccess = onRegistered) },
            enabled = !state.loading && state.name.isNotBlank() && state.email.isNotBlank() && state.password.isNotEmpty(),
        )
        TextButton(onClick = onGoToLogin) { Text("Déjà un compte ? Se connecter") }
    }
}
