package com.doko972.dokoworkout.ui.nutrition

import androidx.compose.foundation.clickable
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
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowLeft
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.FilterChip
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.Meal
import com.doko972.dokoworkout.data.model.MealEntry
import com.doko972.dokoworkout.data.model.NutritionDay
import com.doko972.dokoworkout.ui.components.AuthField
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.theme.Danger
import com.doko972.dokoworkout.ui.theme.Gold
import java.time.LocalDate
import java.time.format.DateTimeFormatter
import java.util.Locale
import kotlin.math.abs
import kotlin.math.roundToInt

// Onglet Nutrition : le jour choisi, objectif / mangé / reste, puis les 4 repas
@Composable
fun NutritionScreen(
    changed: Boolean,                         // vrai au retour de l'ajout d'un aliment : le jour est relu
    onChangeHandled: () -> Unit,
    onAddFood: (date: String, meal: String) -> Unit,
    onOpenProfile: () -> Unit,
    viewModel: NutritionViewModel = viewModel(factory = NutritionViewModel.Factory),
) {
    LaunchedEffect(changed) {
        if (changed) {
            viewModel.load()
            onChangeHandled()
        }
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        DayPicker(viewModel)

        val day = viewModel.state.day
        if (day == null || viewModel.state.error != null) {
            LoadState(viewModel.state.loading, viewModel.state.error, onRetry = viewModel::load)
            return@Column
        }

        TotalsCard(day, onOpenProfile)
        Meal.entries.forEach { meal ->
            MealCard(
                meal = meal,
                entries = day.meals[meal.key].orEmpty(),
                onEdit = viewModel::edit,
                onAdd = { onAddFood(day.date, meal.key) },
            )
        }
        if (day.source.isNotEmpty()) {
            Text("Source : ${day.source}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }

    viewModel.editing?.let { EditDialog(it, viewModel) }
}

private val longDate = DateTimeFormatter.ofPattern("EEEE d MMMM", Locale.FRENCH)

// ‹ Aujourd'hui ›
@Composable
private fun DayPicker(viewModel: NutritionViewModel) {
    val today = LocalDate.now()
    val label = when (viewModel.date) {
        today -> "Aujourd'hui"
        today.minusDays(1) -> "Hier"
        today.plusDays(1) -> "Demain"
        else -> viewModel.date.format(longDate).replaceFirstChar { it.uppercase() }
    }
    Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        IconButton(onClick = viewModel::previousDay) {
            Icon(Icons.AutoMirrored.Filled.KeyboardArrowLeft, contentDescription = "Jour précédent")
        }
        Text(label, style = MaterialTheme.typography.titleLarge, modifier = Modifier.weight(1f))
        IconButton(onClick = viewModel::nextDay, enabled = viewModel.canGoNext) {
            Icon(Icons.AutoMirrored.Filled.KeyboardArrowRight, contentDescription = "Jour suivant")
        }
    }
}

@Composable
private fun TotalsCard(day: NutritionDay, onOpenProfile: () -> Unit) {
    val target = day.target
    val eaten = day.eaten
    DokoCard {
        if (target == null) {
            // Objectif impossible sans profil ou sans pesée : on montre quand même ce qui a été mangé
            Text("Mangé : ${eaten.kcal.roundToInt()} kcal", style = MaterialTheme.typography.titleMedium)
            Text(
                if ("profile" in day.missing) "Remplis ton profil nutrition pour avoir un objectif."
                else "Note ton poids dans Mon corps pour avoir un objectif.",
                style = MaterialTheme.typography.bodyMedium,
            )
            TextButton(onClick = onOpenProfile) { Text("Profil nutrition") }
        } else {
            val left = target.calories - eaten.kcal.roundToInt()
            Text(
                if (left >= 0) "Reste $left kcal" else "Dépassé de ${abs(left)} kcal",
                style = MaterialTheme.typography.headlineSmall,
                fontWeight = FontWeight.Bold,
            )
            Text(
                "Mangé ${eaten.kcal.roundToInt()} sur ${target.calories} kcal",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            Bar(eaten.kcal, target.calories)
            Column(modifier = Modifier.padding(top = 12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                MacroRow("Protéines", eaten.proteinG, target.proteinG)
                MacroRow("Glucides", eaten.carbsG, target.carbsG)
                MacroRow("Lipides", eaten.fatG, target.fatG)
            }
        }
    }
}

@Composable
private fun MacroRow(label: String, eaten: Double, target: Int) {
    Column {
        Row(modifier = Modifier.fillMaxWidth()) {
            Text(label, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.weight(1f))
            Text("${eaten.roundToInt()} / $target g", style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.Bold)
        }
        Bar(eaten, target)
    }
}

// Barre de progression : dorée, rouge au-delà de 100 %
@Composable
private fun Bar(eaten: Double, target: Int) {
    val ratio = if (target > 0) (eaten / target).toFloat() else 0f
    LinearProgressIndicator(
        progress = { ratio.coerceIn(0f, 1f) },
        color = if (ratio > 1f) Danger else Gold,
        modifier = Modifier.fillMaxWidth().padding(top = 4.dp),
    )
}

@Composable
private fun MealCard(meal: Meal, entries: List<MealEntry>, onEdit: (MealEntry) -> Unit, onAdd: () -> Unit) {
    DokoCard {
        Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
            Text(meal.label, style = MaterialTheme.typography.titleMedium, modifier = Modifier.weight(1f))
            if (entries.isNotEmpty()) {
                Text("${entries.sumOf { it.kcal }.roundToInt()} kcal", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
            }
        }
        entries.forEach { entry ->
            HorizontalDivider(modifier = Modifier.padding(vertical = 8.dp))
            // Un appui ouvre la correction (quantité, repas, suppression)
            Row(modifier = Modifier.fillMaxWidth().clickable { onEdit(entry) }, verticalAlignment = Alignment.CenterVertically) {
                Column(modifier = Modifier.weight(1f)) {
                    Text(entry.food.name, style = MaterialTheme.typography.bodyLarge)
                    Text("${formatNumber(entry.quantityG)} g", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Text("${entry.kcal.roundToInt()} kcal", style = MaterialTheme.typography.bodyMedium)
            }
        }
        TextButton(onClick = onAdd) { Text("+ Ajouter un aliment") }
    }
}

@Composable
private fun EditDialog(entry: MealEntry, viewModel: NutritionViewModel) {
    AlertDialog(
        onDismissRequest = viewModel::closeEdit,
        title = { Text(entry.food.name) },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                AuthField("Quantité (g)", viewModel.editQuantity, { viewModel.editQuantity = it }, KeyboardType.Decimal)
                MealChips(viewModel.editMeal) { viewModel.editMeal = it }
                ErrorText(viewModel.saveError)
            }
        },
        confirmButton = {
            TextButton(onClick = viewModel::saveEdit, enabled = !viewModel.saving) { Text("Enregistrer") }
        },
        dismissButton = {
            TextButton(onClick = viewModel::deleteEdit, enabled = !viewModel.saving) {
                Text("Supprimer", color = MaterialTheme.colorScheme.error)
            }
        },
    )
}

// Choix du repas (aussi dans l'écran d'ajout)
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun MealChips(selected: String, onSelect: (String) -> Unit) {
    FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        Meal.entries.forEach { meal ->
            FilterChip(selected = selected == meal.key, onClick = { onSelect(meal.key) }, label = { Text(meal.label) })
        }
    }
}
