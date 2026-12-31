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
import androidx.compose.material.icons.filled.Star
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.FilterChip
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.Food
import com.doko972.dokoworkout.ui.components.AuthField
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.ErrorText
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.theme.DokoTheme
import kotlin.math.roundToInt

// Ajout d'un aliment : recherche (favoris et récents tant qu'elle est vide), puis quantité et repas
@Composable
fun AddFoodScreen(
    onAdded: () -> Unit,
    viewModel: AddFoodViewModel = viewModel(factory = AddFoodViewModel.Factory),
) {
    LaunchedEffect(viewModel.added) { if (viewModel.added) onAdded() }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Title(if (viewModel.isFuture) "Prévoir un aliment" else "Ajouter un aliment")
        AuthField("Rechercher (ex. riz cuit)", viewModel.query, viewModel::changeQuery)
        ErrorText(viewModel.error)

        if (viewModel.query.trim().length >= 2) {
            when {
                viewModel.searching -> Hint("Recherche…")
                viewModel.results.isEmpty() -> Hint("Aucun aliment trouvé.")
                else -> FoodList(null, viewModel.results, viewModel)
            }
        } else {
            if (viewModel.favorites.isNotEmpty()) FoodList("Favoris", viewModel.favorites, viewModel)
            if (viewModel.recent.isNotEmpty()) FoodList("Récents", viewModel.recent, viewModel)
        }

        // Aliment absent de la table : le recopier depuis l'étiquette
        TextButton(onClick = viewModel::openCustomForm) { Text("+ Créer un aliment (étiquette)") }
    }

    viewModel.selected?.let { QuantityDialog(it, viewModel) }
    viewModel.customForm?.let { CustomFoodDialog(it, viewModel) }
}

@Composable
private fun Hint(text: String) {
    Text(text, style = MaterialTheme.typography.bodyLarge)
}

@Composable
private fun FoodList(title: String?, foods: List<Food>, viewModel: AddFoodViewModel) {
    if (title != null) Text(title, style = MaterialTheme.typography.titleMedium)
    DokoCard {
        foods.forEachIndexed { index, food ->
            if (index > 0) HorizontalDivider(modifier = Modifier.padding(vertical = 4.dp))
            Row(modifier = Modifier.fillMaxWidth().clickable { viewModel.select(food) }, verticalAlignment = Alignment.CenterVertically) {
                Column(modifier = Modifier.weight(1f)) {
                    Text(food.name, style = MaterialTheme.typography.bodyLarge)
                    Text(
                        "${food.kcal.roundToInt()} kcal / 100 g" +
                            (food.portionG?.let { " · ${food.portionLabel} = ${formatNumber(it)} g" } ?: "") +
                            if (food.isCustom) " · perso" else "",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                    )
                }
                FavoriteButton(food, viewModel)
            }
        }
    }
}

@Composable
private fun FavoriteButton(food: Food, viewModel: AddFoodViewModel) {
    IconButton(onClick = { viewModel.toggleFavorite(food) }) {
        Icon(
            Icons.Filled.Star,   // doré = favori, gris = non
            contentDescription = if (food.isFavorite) "Retirer des favoris" else "Ajouter aux favoris",
            tint = if (food.isFavorite) DokoTheme.colors.highlight else MaterialTheme.colorScheme.onSurfaceVariant,
        )
    }
}

// Quantité (en portions ou en grammes) et repas, avec ce que ça apporte
// (calculé ici pour l'aperçu, le serveur refait le calcul)
@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun QuantityDialog(food: Food, viewModel: AddFoodViewModel) {
    val grams = viewModel.grams() ?: 0.0
    fun part(per100: Double?) = (per100 ?: 0.0) * grams / 100
    val portionG = food.portionG
    AlertDialog(
        onDismissRequest = viewModel::closeSelection,
        title = { Text(food.name) },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                // Portions (« œuf = 50 g ») ou grammes : seulement si l'aliment a une portion
                if (portionG != null) {
                    FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        FilterChip(
                            selected = viewModel.byPortion,
                            onClick = { viewModel.changeUnit(true) },
                            label = { Text("${food.portionLabel} (${formatNumber(portionG)} g)") },
                        )
                        FilterChip(selected = !viewModel.byPortion, onClick = { viewModel.changeUnit(false) }, label = { Text("grammes") })
                    }
                }
                val label = if (viewModel.byPortion) "Nombre (${food.portionLabel})" else "Quantité (g)"
                AuthField(label, viewModel.quantity, { viewModel.quantity = it }, KeyboardType.Decimal)
                Text(
                    (if (viewModel.byPortion) "${formatNumber(round1(grams))} g · " else "") +
                        "${part(food.kcal).roundToInt()} kcal · P ${formatNumber(round1(part(food.proteinG)))} g · " +
                        "G ${formatNumber(round1(part(food.carbsG)))} g · L ${formatNumber(round1(part(food.fatG)))} g",
                    style = MaterialTheme.typography.bodyMedium,
                )
                MealChips(viewModel.meal) { viewModel.meal = it }
                ErrorText(viewModel.saveError)
                // Son aliment perso : corriger ses valeurs ou lui donner une portion
                if (food.isCustom) {
                    TextButton(onClick = { viewModel.editCustomFood(food) }) { Text("Modifier l'aliment") }
                }
            }
        },
        confirmButton = {
            TextButton(onClick = viewModel::add, enabled = !viewModel.saving) {
                Text(if (viewModel.saving) "Envoi…" else if (viewModel.isFuture) "Prévoir" else "Ajouter")
            }
        },
        dismissButton = { TextButton(onClick = viewModel::closeSelection) { Text("Annuler") } },
    )
}

private fun round1(value: Double) = (value * 10).roundToInt() / 10.0

@Composable
private fun CustomFoodDialog(form: CustomFoodForm, viewModel: AddFoodViewModel) {
    fun update(change: CustomFoodForm) {
        viewModel.customForm = change
    }
    AlertDialog(
        onDismissRequest = { viewModel.customForm = null },
        title = { Text(if (form.foodId == null) "Créer un aliment" else "Modifier l'aliment") },
        text = {
            Column(modifier = Modifier.verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("Valeurs pour 100 g, recopiées de l'étiquette.", style = MaterialTheme.typography.bodyMedium)
                AuthField("Nom", form.name, { update(form.copy(name = it)) })
                AuthField("Calories (kcal)", form.kcal, { update(form.copy(kcal = it)) }, KeyboardType.Decimal)
                AuthField("Protéines (g)", form.protein, { update(form.copy(protein = it)) }, KeyboardType.Decimal)
                AuthField("Glucides (g)", form.carbs, { update(form.copy(carbs = it)) }, KeyboardType.Decimal)
                AuthField("Lipides (g)", form.fat, { update(form.copy(fat = it)) }, KeyboardType.Decimal)
                Text("Portion (facultatif) : par exemple galette, 240 g.", style = MaterialTheme.typography.bodyMedium)
                AuthField("Nom de la portion", form.portionLabel, { update(form.copy(portionLabel = it)) })
                AuthField("Poids d'une portion (g)", form.portionG, { update(form.copy(portionG = it)) }, KeyboardType.Decimal)
                ErrorText(viewModel.saveError)
            }
        },
        confirmButton = {
            TextButton(onClick = viewModel::saveCustomFood, enabled = !viewModel.saving) {
                Text(if (form.foodId == null) "Créer" else "Enregistrer")
            }
        },
        dismissButton = { TextButton(onClick = { viewModel.customForm = null }) { Text("Annuler") } },
    )
}
