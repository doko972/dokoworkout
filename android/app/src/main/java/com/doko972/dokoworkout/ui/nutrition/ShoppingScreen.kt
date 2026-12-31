package com.doko972.dokoworkout.ui.nutrition

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.selection.toggleable
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Checkbox
import androidx.compose.material3.FilterChip
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.Aisle
import com.doko972.dokoworkout.data.model.ShoppingItem
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Liste de courses de la semaine, par rayon, avec une case par article
@Composable
fun ShoppingScreen(viewModel: ShoppingViewModel = viewModel(factory = ShoppingViewModel.Factory)) {
    val state = viewModel.state
    var hideChecked by rememberSaveable { mutableStateOf(false) }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Title("Liste de courses")
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            FilterChip(selected = !viewModel.nextWeek, onClick = { viewModel.showWeek(false) }, label = { Text("Cette semaine") })
            FilterChip(selected = viewModel.nextWeek, onClick = { viewModel.showWeek(true) }, label = { Text("Semaine prochaine") })
        }

        val list = state.list
        if (list == null) {
            LoadState(state.loading, state.error, onRetry = viewModel::load)
            return@Column
        }
        if (list.aisles.isEmpty()) {
            Text("Aucun repas prévu cette semaine-là. Crée la semaine depuis le back-office, ou ajoute des aliments aux jours à venir.")
            return@Column
        }

        val total = list.aisles.sumOf { it.items.size }
        DokoCard {
            Text("${state.checked.size} / $total articles dans le panier", style = MaterialTheme.typography.titleMedium)
            LinearProgressIndicator(
                progress = { state.checked.size / total.toFloat() },
                modifier = Modifier.fillMaxWidth().padding(vertical = 8.dp),
                color = DokoTheme.colors.highlight,
            )
            Text(
                "Repas prévus sur ${list.days} jour${if (list.days > 1) "s" else ""}. Pense à déduire ce que tu as déjà.",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            FilterChip(selected = hideChecked, onClick = { hideChecked = !hideChecked }, label = { Text("Masquer les articles cochés") })
        }

        list.aisles.forEach { AisleCard(it, state.checked, hideChecked, onToggle = viewModel::toggle) }
        if (state.checked.isNotEmpty()) TextButton(onClick = viewModel::uncheckAll) { Text("Tout décocher") }
    }
}

@Composable
private fun AisleCard(aisle: Aisle, checked: Set<String>, hideChecked: Boolean, onToggle: (ShoppingItem) -> Unit) {
    val count = aisle.items.count { checkKey(it) in checked }
    DokoCard {
        Row {
            Text(aisle.name, style = MaterialTheme.typography.titleMedium, modifier = Modifier.weight(1f))
            Text(if (count == aisle.items.size) "✓ complet" else "$count / ${aisle.items.size}", color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        aisle.items.forEach { item ->
            val isChecked = checkKey(item) in checked
            if (!isChecked || !hideChecked) {
                // Toute la ligne est cliquable, plus facile à toucher dans le magasin
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .heightIn(min = 48.dp)
                        .toggleable(value = isChecked, role = Role.Checkbox, onValueChange = { onToggle(item) }),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                ) {
                    Checkbox(checked = isChecked, onCheckedChange = null)
                    Column {
                        Text(item.name, textDecoration = if (isChecked) TextDecoration.LineThrough else null)
                        Text(item.quantity, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
            }
        }
    }
}
