package com.doko972.dokoworkout.ui.components

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.material3.FilterChip
import androidx.compose.material3.FilterChipDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.unit.dp
import com.doko972.dokoworkout.data.model.ExerciseFeedback
import com.doko972.dokoworkout.data.model.FEELINGS
import com.doko972.dokoworkout.data.model.MAX_RIR
import com.doko972.dokoworkout.ui.formatRir
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Pastilles Ressenti et RIR d'un exercice, sur fond sombre (repos et fin de séance).
// Facultatif : toucher une pastille choisie l'efface.
@OptIn(ExperimentalLayoutApi::class)
@Composable
fun FeedbackPicker(feedback: ExerciseFeedback, onChange: (ExerciseFeedback) -> Unit) {
    Column {
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            FEELINGS.forEach { (key, label) ->
                val selected = feedback.feeling == key
                DarkChip(label, selected) { onChange(feedback.copy(feeling = if (selected) null else key)) }
            }
        }
        Text("RIR : répétitions en réserve à la dernière série", style = MaterialTheme.typography.bodySmall, color = DokoTheme.colors.onDarkMuted)
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            for (rir in 0..MAX_RIR) {
                val selected = feedback.rir == rir
                DarkChip(formatRir(rir), selected) { onChange(feedback.copy(rir = if (selected) null else rir)) }
            }
        }
    }
}

@Composable
private fun DarkChip(label: String, selected: Boolean, onClick: () -> Unit) {
    val colors = DokoTheme.colors
    FilterChip(
        selected = selected,
        onClick = onClick,
        label = { Text(label) },
        colors = FilterChipDefaults.filterChipColors(
            labelColor = colors.onDark,
            selectedContainerColor = colors.accent,
            selectedLabelColor = colors.onAccent,
        ),
        border = FilterChipDefaults.filterChipBorder(enabled = true, selected = selected, borderColor = colors.onDarkMuted),
    )
}
