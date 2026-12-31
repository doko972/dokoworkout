package com.doko972.dokoworkout.ui.components

import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonColors
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Bouton principal : pilule de la couleur d'accent du thème, pleine largeur, 48 dp de haut minimum (zone tactile)
@Composable
fun PrimaryButton(text: String, onClick: () -> Unit, modifier: Modifier = Modifier, enabled: Boolean = true) {
    Button(
        onClick = onClick,
        enabled = enabled,
        colors = accentButtonColors(),
        modifier = modifier.fillMaxWidth().heightIn(min = 48.dp),
    ) {
        Text(text)
    }
}

// Couleurs d'accent, aussi utilisées par le bouton « Passer » du repos
@Composable
fun accentButtonColors(): ButtonColors = ButtonDefaults.buttonColors(containerColor = DokoTheme.colors.accent, contentColor = DokoTheme.colors.onAccent)
