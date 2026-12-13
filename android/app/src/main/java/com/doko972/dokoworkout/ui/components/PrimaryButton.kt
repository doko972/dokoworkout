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
import com.doko972.dokoworkout.ui.theme.Gold
import com.doko972.dokoworkout.ui.theme.TextMain

// Bouton principal : pilule dorée, texte bleu nuit, pleine largeur, 48 dp de haut minimum (zone tactile)
@Composable
fun PrimaryButton(text: String, onClick: () -> Unit, modifier: Modifier = Modifier, enabled: Boolean = true) {
    Button(
        onClick = onClick,
        enabled = enabled,
        colors = goldButtonColors(),
        modifier = modifier.fillMaxWidth().heightIn(min = 48.dp),
    ) {
        Text(text)
    }
}

// Couleurs dorées, aussi utilisées par le bouton « Passer » du repos
@Composable
fun goldButtonColors(): ButtonColors = ButtonDefaults.buttonColors(containerColor = Gold, contentColor = TextMain)
