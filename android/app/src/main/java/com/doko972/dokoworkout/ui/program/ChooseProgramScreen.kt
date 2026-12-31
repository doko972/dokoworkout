package com.doko972.dokoworkout.ui.program

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.Title

// Choix d'un programme modèle (Reprise, Sèche, Volume) : une carte par modèle
@Composable
fun ChooseProgramScreen(
    onChosen: () -> Unit,
    viewModel: ChooseProgramViewModel = viewModel(factory = ChooseProgramViewModel.Factory),
) {
    val state = viewModel.state

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(24.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Title("Choisis ton programme")
        Text(
            "Tu pourras en changer plus tard depuis ton profil.",
            style = MaterialTheme.typography.bodyMedium,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
        )

        if (state.loading || state.templates.isEmpty() && state.error != null) {
            LoadState(state.loading, state.error, onRetry = viewModel::load)
        } else if (state.templates.isEmpty()) {
            Text("Aucun programme n'est proposé pour l'instant.", style = MaterialTheme.typography.bodyLarge)
        } else {
            ErrorText(state.error)   // échec du choix : la liste reste affichée
            state.templates.forEach { program ->
                DokoCard(withImage = true, imageUrl = program.imageUrl) {
                    Text(program.name, style = MaterialTheme.typography.titleMedium)
                    Text(
                        program.workouts.joinToString(" · ") { it.name },   // ex. "Tirage · Poussée · Jambes"
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(top = 4.dp, bottom = 16.dp),
                    )
                    PrimaryButton(
                        text = if (state.choosingId == program.id) "Un instant…" else "Choisir",
                        onClick = { viewModel.choose(program.id, onSuccess = onChosen) },
                        enabled = state.choosingId == null,
                    )
                }
            }
        }
    }
}
