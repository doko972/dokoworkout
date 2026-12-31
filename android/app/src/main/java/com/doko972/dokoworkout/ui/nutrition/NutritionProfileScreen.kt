package com.doko972.dokoworkout.ui.nutrition

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.FilterChip
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.ActivityLevel
import com.doko972.dokoworkout.data.model.NutritionDay
import com.doko972.dokoworkout.data.model.NutritionGoal
import com.doko972.dokoworkout.data.model.NutritionSex
import com.doko972.dokoworkout.data.model.NutritionTarget
import com.doko972.dokoworkout.ui.components.AuthField
import com.doko972.dokoworkout.ui.components.DateMask
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatNumber
import kotlin.math.abs
import kotlin.math.roundToInt

// Profil nutrition : objectif du jour (avec le détail du calcul) puis le formulaire du profil
@Composable
fun NutritionProfileScreen(
    onOpenBody: () -> Unit,
    viewModel: NutritionProfileViewModel = viewModel(factory = NutritionProfileViewModel.Factory),
) {
    val state = viewModel.state
    val day = state.day

    if (day == null) {
        LoadState(state.loading, state.error, onRetry = viewModel::load)
        return
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Title("Profil nutrition")
        TargetCard(day, onOpenBody)
        ProfileForm(viewModel)
    }
}

@Composable
private fun TargetCard(day: NutritionDay, onOpenBody: () -> Unit) {
    val target = day.target
    DokoCard {
        Text("Objectif aujourd'hui", style = MaterialTheme.typography.titleMedium)
        if (target == null) {
            // Ce qui manque pour calculer : le profil (formulaire ci-dessous) et/ou une pesée
            if ("profile" in day.missing) Hint("Remplis ton profil ci-dessous.")
            if ("weight" in day.missing) {
                Hint("Note ton poids dans Mon corps.")
                TextButton(onClick = onOpenBody) { Text("Ouvrir Mon corps") }
            }
        } else {
            TargetDetail(day, target)
        }
    }
}

@Composable
private fun TargetDetail(day: NutritionDay, target: NutritionTarget) {
    Text("${target.calories} kcal", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
    Text(
        "Protéines ${target.proteinG} g · Glucides ${target.carbsG} g · Lipides ${target.fatG} g",
        style = MaterialTheme.typography.bodyLarge,
    )
    if (target.lowCarbs) {
        Text(
            "Glucides sous 2 g/kg : peu pour bien récupérer des séances.",
            color = MaterialTheme.colorScheme.error,
            style = MaterialTheme.typography.bodyMedium,
        )
    }

    // Détail du calcul, pour comprendre d'où vient le chiffre
    Column(modifier = Modifier.padding(top = 12.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
        CalcRow("Métabolisme de base (${formatNumber(day.weightKg ?: 0.0)} kg, ${day.age} ans)", "${target.bmr} kcal")
        CalcRow("Activité hors sport × ${formatNumber(target.activityFactor)}", "${target.maintenance} kcal")
        day.sessions.forEach { session ->
            CalcRow("${session.name} (${session.minutes} min, MET ${formatNumber(session.met)})", "+${session.kcal} kcal")
        }
        if (day.sessions.isEmpty()) CalcRow("Pas de séance terminée aujourd'hui", "+0 kcal")
        val percent = (target.adjustment * 100).roundToInt()
        val sign = if (percent > 0) "+" else if (percent < 0) "−" else ""
        CalcRow("Ajustement de l'objectif", "$sign${abs(percent)} %")
    }
}

@Composable
private fun CalcRow(label: String, value: String) {
    Row(modifier = Modifier.fillMaxWidth()) {
        Text(label, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.weight(1f))
        Text(value, style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.Bold)
    }
}

@Composable
private fun Hint(text: String) {
    Text(text, style = MaterialTheme.typography.bodyLarge)
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun ProfileForm(viewModel: NutritionProfileViewModel) {
    DokoCard {
        Text("Mon profil", style = MaterialTheme.typography.titleMedium, modifier = Modifier.padding(bottom = 8.dp))
        Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
            AuthField("Date de naissance (JJ/MM/AAAA)", viewModel.birthDate, viewModel::changeBirthDate, KeyboardType.Number, DateMask)
            AuthField("Taille (cm)", viewModel.height, { viewModel.height = it }, KeyboardType.Number)

            Label("Sexe")
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                NutritionSex.entries.forEach { option ->
                    FilterChip(selected = viewModel.sex == option, onClick = { viewModel.sex = option }, label = { Text(option.label) })
                }
            }

            // Libellés longs : une pastille par ligne
            Label("Activité hors sport")
            ActivityLevel.entries.forEach { option ->
                FilterChip(
                    selected = viewModel.activity == option,
                    onClick = { viewModel.activity = option },
                    label = { Text(option.label) },
                    modifier = Modifier.fillMaxWidth(),
                )
            }

            Label("Objectif")
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                NutritionGoal.entries.forEach { option ->
                    FilterChip(selected = viewModel.goal == option, onClick = { viewModel.goal = option }, label = { Text(option.label) })
                }
            }

            ErrorText(viewModel.saveError)
            if (viewModel.saved) {
                Text("Profil enregistré.", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.primary)
            }
            PrimaryButton(
                if (viewModel.saving) "Enregistrement…" else "Enregistrer",
                onClick = viewModel::save,
                enabled = !viewModel.saving,
            )
        }
    }
}

@Composable
private fun Label(text: String) {
    Text(text, style = MaterialTheme.typography.labelLarge, modifier = Modifier.padding(top = 8.dp))
}
