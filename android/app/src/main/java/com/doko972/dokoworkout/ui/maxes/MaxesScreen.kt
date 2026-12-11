package com.doko972.dokoworkout.ui.maxes

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.PrimaryButton

// Saisie des perfs : une carte par exercice à charge du programme actif
@Composable
fun MaxesScreen(
    onDone: () -> Unit,
    viewModel: MaxesViewModel = viewModel(factory = MaxesViewModel.Factory),
) {
    val state = viewModel.state

    Column(
        modifier = Modifier.fillMaxSize().imePadding().verticalScroll(rememberScrollState()).padding(24.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Text("Mes max", style = MaterialTheme.typography.titleLarge)
        Text(
            "Pour chaque exercice, entre une perf récente : la charge et le nombre de répétitions, de 6 à 10. " +
                "Mets 1 répétition si tu connais ton max réel. Tes charges de départ seront calculées à partir de là.",
            style = MaterialTheme.typography.bodyMedium,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
        )

        if (state.loading || state.rows.isEmpty() && state.error != null) {
            LoadState(state.loading, state.error, onRetry = viewModel::load)
        } else if (state.rows.isEmpty()) {
            Text("Ton programme n'a pas d'exercice avec charge.", style = MaterialTheme.typography.bodyLarge)
        } else {
            state.rows.forEach { row ->
                DokoCard {
                    Text(row.name, style = MaterialTheme.typography.titleMedium)
                    if (row.currentMaxKg != null) {
                        Text("Max actuel : ${formatKg(row.currentMaxKg)} kg", style = MaterialTheme.typography.bodyMedium)
                    }
                    Row(
                        modifier = Modifier.fillMaxWidth().padding(top = 12.dp),
                        horizontalArrangement = Arrangement.spacedBy(12.dp),
                    ) {
                        NumberField("Charge (kg)", row.load, { viewModel.onLoadChange(row.exerciseId, it) }, KeyboardType.Decimal, Modifier.weight(1f))
                        NumberField("Répétitions", row.reps, { viewModel.onRepsChange(row.exerciseId, it) }, KeyboardType.Number, Modifier.weight(1f))
                    }
                }
            }
            ErrorText(state.error)
        }

        PrimaryButton(
            text = if (state.saving) "Enregistrement…" else "Enregistrer",
            onClick = { viewModel.save(onSuccess = onDone) },
            enabled = !state.loading && !state.saving,
        )
        TextButton(onClick = onDone) { Text("Plus tard") }
    }
}

@Composable
private fun NumberField(label: String, value: String, onValueChange: (String) -> Unit, keyboardType: KeyboardType, modifier: Modifier) {
    OutlinedTextField(
        value = value,
        onValueChange = onValueChange,
        label = { Text(label) },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = keyboardType),
        shape = MaterialTheme.shapes.medium,
        modifier = modifier,
    )
}

// 96.0 -> "96" ; 82.5 -> "82,5"
private fun formatKg(value: Double): String =
    if (value % 1.0 == 0.0) value.toInt().toString() else value.toString().replace('.', ',')
