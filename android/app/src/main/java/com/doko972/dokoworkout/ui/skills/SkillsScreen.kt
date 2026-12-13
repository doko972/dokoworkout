package com.doko972.dokoworkout.ui.skills

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.data.model.Skill
import com.doko972.dokoworkout.data.model.SkillLevel
import com.doko972.dokoworkout.ui.components.Badge
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.ProgressRing
import com.doko972.dokoworkout.ui.formatValue
import com.doko972.dokoworkout.ui.theme.SaiyanBlue
import com.doko972.dokoworkout.ui.theme.Placeholder
import com.doko972.dokoworkout.ui.theme.Success

// Skills street workout (skills.js) : une carte par skill, l'échelle de niveaux se déplie au toucher
@Composable
fun SkillsScreen(viewModel: SkillsViewModel = viewModel(factory = SkillsViewModel.Factory)) {
    val state = viewModel.state

    if (state.loading || state.error != null) {
        LoadState(state.loading, state.error, onRetry = viewModel::load)
        return
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Text("Skills", style = MaterialTheme.typography.titleLarge)
        Text("Progression au poids du corps, niveau par niveau.", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)

        state.skills.forEach { skill ->
            SkillCard(skill, opened = state.openedId == skill.id, onClick = { viewModel.toggle(skill.id) })
        }
    }
}

@Composable
private fun SkillCard(skill: Skill, opened: Boolean, onClick: () -> Unit) {
    val current = skill.levels.find { it.level == skill.currentLevel }

    DokoCard(modifier = Modifier.clickable(onClick = onClick), withImage = true, imageUrl = skill.imageUrl) {
        Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
            Column(modifier = Modifier.weight(1f)) {
                Text(skill.name, style = MaterialTheme.typography.titleMedium)
                Text(
                    "Niv. ${skill.currentLevel} : ${current?.name.orEmpty()}",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
            }
            ProgressRing(skillProgress(skill))
        }

        if (opened) {
            HorizontalDivider(modifier = Modifier.padding(vertical = 12.dp))
            Text("Échelle de progression", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
            skill.levels.forEach { level -> LadderStep(level, skill.currentLevel, skill.measure) }
        }
    }
}

// Une marche de l'échelle : validée (✓ vert), en cours (bleu tenue) ou verrouillée (gris)
@Composable
private fun LadderStep(level: SkillLevel, currentLevel: Int, measure: String) {
    val (mark, color) = when {
        level.level < currentLevel -> "✓" to Success
        level.level == currentLevel -> "${level.level}" to SaiyanBlue
        else -> "🔒" to Placeholder
    }
    Row(
        modifier = Modifier.fillMaxWidth().padding(top = 12.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        Badge(mark, color)
        Column(modifier = Modifier.weight(1f)) {
            Text("Niv. ${level.level} : ${level.name}", style = MaterialTheme.typography.bodyLarge)
            Text(
                "Objectif : ${level.targetSets} × ${formatValue(level.targetValue, measure)}",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
        }
    }
}

// Comme la maquette : niveaux validés / nombre de niveaux (niveau 3 en cours sur 4 -> 50 %)
private fun skillProgress(skill: Skill): Int =
    if (skill.levels.isEmpty()) 0 else Math.round((skill.currentLevel - 1) * 100f / skill.levels.size)
