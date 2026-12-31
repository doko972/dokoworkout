package com.doko972.dokoworkout.ui.errors

import android.content.Intent
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.selection.SelectionContainer
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.doko972.dokoworkout.DokoApp
import com.doko972.dokoworkout.data.ErrorEntry
import com.doko972.dokoworkout.data.ErrorLog
import com.doko972.dokoworkout.ui.components.Badge
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.PrimaryButton
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatSavedAt

// Le journal des erreurs créé par AppContainer, pour les écrans qui en ont besoin
@Composable
fun rememberErrorLog(): ErrorLog {
    val context = LocalContext.current
    return remember { (context.applicationContext as DokoApp).container.errorLog }
}

// Journal des erreurs : la liste (touchée = détail technique), Partager et Effacer
@Composable
fun ErrorLogScreen() {
    val context = LocalContext.current
    val errorLog = rememberErrorLog()
    var entries by remember { mutableStateOf(errorLog.all()) }
    var opened by remember { mutableStateOf<Long?>(null) }   // heure de l'erreur dépliée (une à la fois)

    // Le journal est vu : plus besoin de le signaler sur l'Accueil
    LaunchedEffect(Unit) { errorLog.dismissCrashNotice() }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Title("Journal des erreurs")
        Text(
            if (entries.isEmpty()) "Aucune erreur notée." else "${entries.size} erreur(s), la plus récente en premier (30 au maximum).",
            style = MaterialTheme.typography.bodyMedium,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
        )

        if (entries.isNotEmpty()) {
            // Partager : ouvre le choix d'appli Android (mail, WhatsApp...) avec tout le journal en texte
            PrimaryButton("Partager", onClick = {
                val send = Intent(Intent.ACTION_SEND)
                    .setType("text/plain")
                    .putExtra(Intent.EXTRA_SUBJECT, "Journal des erreurs Doko Saiyan")
                    .putExtra(Intent.EXTRA_TEXT, entries.joinToString("\n\n") { it.toShareText() })
                context.startActivity(Intent.createChooser(send, "Partager le journal"))
            })
            OutlinedButton(onClick = { errorLog.clear(); entries = emptyList() }) { Text("Effacer le journal") }
        }

        entries.forEach { entry ->
            val isOpen = opened == entry.time
            DokoCard(modifier = Modifier.clickable { opened = if (isOpen) null else entry.time }) {
                Badge(
                    if (entry.kind == "plantage") "Plantage" else "Serveur",
                    if (entry.kind == "plantage") MaterialTheme.colorScheme.error else MaterialTheme.colorScheme.primary,
                )
                Text(entry.title, style = MaterialTheme.typography.titleMedium, modifier = Modifier.padding(top = 8.dp))
                Text(
                    "${formatSavedAt(entry.time)} · écran ${entry.screen ?: "?"}",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
                if (isOpen) {
                    // Texte sélectionnable : un appui long permet d'en copier une partie
                    SelectionContainer {
                        Text(
                            "${entry.app}\n\n${entry.detail}",
                            fontFamily = FontFamily.Monospace,
                            fontSize = 11.sp,
                            modifier = Modifier.padding(top = 12.dp),
                        )
                    }
                }
            }
        }
    }
}

// Une erreur en texte brut, pour le partage
private fun ErrorEntry.toShareText(): String =
    "[${kind.uppercase()}] ${formatSavedAt(time)} · écran ${screen ?: "?"}\n$title\n$app\n$detail"
