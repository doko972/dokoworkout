package com.doko972.dokoworkout.ui.nutrition

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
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
import com.doko972.dokoworkout.data.model.Macros
import com.doko972.dokoworkout.data.model.MealEntry
import com.doko972.dokoworkout.data.model.NutritionDay
import com.doko972.dokoworkout.data.model.NutritionTarget
import com.doko972.dokoworkout.ui.components.AuthField
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.theme.DokoTheme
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
    onOpenSummary: () -> Unit,
    onOpenShopping: () -> Unit,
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

        TotalsCard(day, viewModel.isFuture, onOpenProfile)
        // Échec de « Mangé » / « Pas mangé » (la fenêtre de correction affiche ses propres erreurs)
        if (viewModel.editing == null) ErrorText(viewModel.saveError)
        // Pour comprendre une progression ou une régression : les 14 derniers jours
        TextButton(onClick = onOpenSummary) { Text("Voir le bilan 14 jours") }
        TextButton(onClick = onOpenShopping) { Text("Liste de courses") }
        Meal.entries.forEach { meal ->
            MealCard(
                meal = meal,
                entries = day.meals[meal.key].orEmpty(),
                isFuture = viewModel.isFuture,
                onEdit = viewModel::edit,
                onConfirm = viewModel::confirm,
                onConfirmAll = viewModel::confirmAll,
                saving = viewModel.saving,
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
        Title(label, modifier = Modifier.weight(1f))
        IconButton(onClick = viewModel::nextDay, enabled = viewModel.canGoNext) {
            Icon(Icons.AutoMirrored.Filled.KeyboardArrowRight, contentDescription = "Jour suivant")
        }
    }
}

@Composable
private fun TotalsCard(day: NutritionDay, isFuture: Boolean, onOpenProfile: () -> Unit) {
    val target = day.target
    val eaten = day.eaten
    val planned = day.planned
    DokoCard {
        if (target == null) {
            // Objectif impossible sans profil ou sans pesée : on montre quand même le mangé (ou le prévu)
            Text(
                if (isFuture) "Prévu : ${(planned?.kcal ?: 0.0).roundToInt()} kcal" else "Mangé : ${eaten.kcal.roundToInt()} kcal",
                style = MaterialTheme.typography.titleMedium,
            )
            Text(
                if ("profile" in day.missing) "Remplis ton profil nutrition pour avoir un objectif."
                else "Note ton poids dans Mon corps pour avoir un objectif.",
                style = MaterialTheme.typography.bodyMedium,
            )
            TextButton(onClick = onOpenProfile) { Text("Profil nutrition") }
        } else if (isFuture) {
            // Jour à venir : le menu prévu comparé à l'objectif (sans séance : elle s'ajoutera une fois faite)
            val plannedMacros = planned ?: Macros()
            Text("Prévu : ${plannedMacros.kcal.roundToInt()} kcal", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
            Text(
                "Objectif ${target.calories} kcal, sans compter une séance",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            Bar(plannedMacros.kcal, target.calories)
            MacroRows(plannedMacros, target)
        } else {
            val left = target.calories - eaten.kcal.roundToInt()
            Text(
                if (left >= 0) "Reste $left kcal" else "Dépassé de ${abs(left)} kcal",
                style = MaterialTheme.typography.headlineSmall,
                fontWeight = FontWeight.Bold,
            )
            Text(
                "Mangé ${eaten.kcal.roundToInt()} sur ${target.calories} kcal" +
                    (planned?.let { " · prévu ${it.kcal.roundToInt()}" } ?: ""),
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            Bar(eaten.kcal, target.calories)
            MacroRows(eaten, target)
        }
        if (!isFuture && day.pending > 0) {
            Text(
                "${day.pending} aliment${if (day.pending > 1) "s" else ""} prévu${if (day.pending > 1) "s" else ""} à confirmer",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.primary,
                modifier = Modifier.padding(top = 8.dp),
            )
        }
    }
}

@Composable
private fun MacroRows(macros: Macros, target: NutritionTarget) {
    Column(modifier = Modifier.padding(top = 12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
        MacroRow("Protéines", macros.proteinG, target.proteinG)
        MacroRow("Glucides", macros.carbsG, target.carbsG)
        MacroRow("Lipides", macros.fatG, target.fatG)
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
        color = if (ratio > 1f) MaterialTheme.colorScheme.error else DokoTheme.colors.highlight,
        modifier = Modifier.fillMaxWidth().padding(top = 4.dp),
    )
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun MealCard(
    meal: Meal,
    entries: List<MealEntry>,
    isFuture: Boolean,
    onEdit: (MealEntry) -> Unit,
    onConfirm: (MealEntry, Boolean) -> Unit,
    onConfirmAll: (List<MealEntry>) -> Unit,
    saving: Boolean,
    onAdd: () -> Unit,
) {
    // Total du repas : le prévu pour un jour à venir, sinon le mangé
    val total = if (isFuture) entries.sumOf { it.plannedKcal ?: 0.0 } else entries.sumOf { it.kcal }
    DokoCard {
        Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
            Text(meal.label, style = MaterialTheme.typography.titleMedium, modifier = Modifier.weight(1f))
            if (entries.isNotEmpty()) {
                Text("${total.roundToInt()} kcal", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
            }
        }
        // Repas prévu à l'avance : un seul appui confirme ses lignes en attente (utile à partir de deux)
        val pending = if (isFuture) emptyList() else entries.filter { it.quantityG == null }
        if (pending.size > 1) {
            TextButton(onClick = { onConfirmAll(pending) }, enabled = !saving) { Text("Tout mangé (${pending.size} aliments)") }
        }
        entries.forEach { entry ->
            HorizontalDivider(modifier = Modifier.padding(vertical = 8.dp))
            EntryRow(entry, isFuture, onEdit)
            // Le jour venu, une ligne prévue attend sa confirmation (« Modifier » = toucher la ligne).
            // FlowRow et marges réduites : un bouton qui ne tient pas passe à la ligne au lieu d'être écrasé
            if (!isFuture && entry.quantityG == null) {
                val padding = PaddingValues(horizontal = 8.dp)
                FlowRow {
                    TextButton(onClick = { onConfirm(entry, true) }, enabled = !saving, contentPadding = padding) { Text("Mangé") }
                    TextButton(onClick = { onEdit(entry) }, enabled = !saving, contentPadding = padding) { Text("Modifier") }
                    TextButton(onClick = { onConfirm(entry, false) }, enabled = !saving, contentPadding = padding) {
                        Text("Pas mangé", color = MaterialTheme.colorScheme.error)
                    }
                }
            }
        }
        TextButton(onClick = onAdd) { Text(if (isFuture) "+ Prévoir un aliment" else "+ Ajouter un aliment") }
    }
}

// Une ligne : nom, quantités (mangée et/ou prévue) et calories. Un appui ouvre la correction.
@Composable
private fun EntryRow(entry: MealEntry, isFuture: Boolean, onEdit: (MealEntry) -> Unit) {
    val planned = entry.plannedG?.let { "prévu ${formatNumber(it)} g" }
    val (detail, kcal) = when {
        isFuture || entry.quantityG == null -> (planned ?: "") to (entry.plannedKcal ?: 0.0)
        entry.quantityG == 0.0 -> "pas mangé" + (planned?.let { " ($it)" } ?: "") to 0.0
        else -> "${formatNumber(entry.quantityG)} g" + (planned?.let { " ($it)" } ?: "") to entry.kcal
    }
    val muted = MaterialTheme.colorScheme.onSurfaceVariant
    Row(modifier = Modifier.fillMaxWidth().clickable { onEdit(entry) }, verticalAlignment = Alignment.CenterVertically) {
        Column(modifier = Modifier.weight(1f)) {
            Text(entry.food.name, style = MaterialTheme.typography.bodyLarge)
            Text(detail, style = MaterialTheme.typography.bodyMedium, color = muted)
        }
        Text(
            "${kcal.roundToInt()} kcal",
            style = MaterialTheme.typography.bodyMedium,
            // Prévu pas encore mangé : en gris
            color = if (!isFuture && entry.quantityG == null) muted else MaterialTheme.colorScheme.onSurface,
        )
    }
}

@Composable
private fun EditDialog(entry: MealEntry, viewModel: NutritionViewModel) {
    AlertDialog(
        onDismissRequest = viewModel::closeEdit,
        title = { Text(entry.food.name) },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                val label = if (viewModel.isFuture) "Quantité prévue (g)" else "Quantité mangée (g)"
                AuthField(label, viewModel.editQuantity, { viewModel.editQuantity = it }, KeyboardType.Decimal)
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
