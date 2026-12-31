package com.doko972.dokoworkout.ui.login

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

// Écran Connexion, d'après login.js de la maquette
@Composable
fun LoginScreen(
    onLoggedIn: () -> Unit,
    onGoToRegister: () -> Unit,
    viewModel: LoginViewModel = viewModel(factory = LoginViewModel.Factory),
) {
    val state = viewModel.state

    Column(
        modifier = Modifier
            .fillMaxSize()
            .imePadding()                          // remonte le contenu au-dessus du clavier
            .verticalScroll(rememberScrollState())
            .padding(24.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Text(stringResource(R.string.app_name), style = MaterialTheme.typography.headlineLarge)
        Title("Connexion")

        AuthField("E-mail", state.email, viewModel::onEmailChange, KeyboardType.Email)
        AuthField("Mot de passe", state.password, viewModel::onPasswordChange, KeyboardType.Password)
        ErrorText(state.error)

        PrimaryButton(
            text = if (state.loading) "Connexion…" else "Se connecter",
            onClick = { viewModel.login(onSuccess = onLoggedIn) },
            enabled = !state.loading && state.email.isNotBlank() && state.password.isNotEmpty(),
        )
        TextButton(onClick = onGoToRegister) { Text("Pas encore de compte ? S'inscrire") }
    }
}
