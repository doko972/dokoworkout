package com.doko972.dokoworkout.ui.profile

import androidx.compose.foundation.clickable
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.automirrored.filled.List
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.Face
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material3.Icon
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.selection.toggleable
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.doko972.dokoworkout.ui.components.Badge
import com.doko972.dokoworkout.ui.components.DokoCard
import com.doko972.dokoworkout.ui.components.LoadState
import com.doko972.dokoworkout.ui.components.ProgressRing
import com.doko972.dokoworkout.ui.components.Title
import com.doko972.dokoworkout.ui.formatBest
import com.doko972.dokoworkout.ui.formatDuration
import com.doko972.dokoworkout.ui.shortDate
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Profil (profile.js) : compte, programme et max, historique, déconnexion
@Composable
fun ProfileScreen(
    onChangeProgram: () -> Unit,
    onEditMaxes: () -> Unit,
    onOpenLog: (Int) -> Unit,
    onOpenErrors: () -> Unit,
    onOpenProgress: (Int) -> Unit,
    onOpenBody: () -> Unit,
    onOpenNutrition: () -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: ProfileViewModel = viewModel(factory = ProfileViewModel.Factory),
) {
    val state = viewModel.state
    val user = state.user

    if (user == null) {
        LoadState(state.loading, state.error, onRetry = viewModel::load)
        return
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Column {
            Title(user.name)
            Text(user.email, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }

        // Raccourcis du compte : une carte, une ligne par écran (pastille dorée, titre, explication, chevron)
        DokoCard {
            MenuRow(Icons.AutoMirrored.Filled.List, "Mon programme", "Changer de programme", onChangeProgram)
            HorizontalDivider(modifier = Modifier.padding(vertical = 12.dp))
            MenuRow(Icons.Filled.Edit, "Mes max", "Perfs de référence des charges", onEditMaxes)
            HorizontalDivider(modifier = Modifier.padding(vertical = 12.dp))
            MenuRow(Icons.Filled.Face, "Mon corps", "Poids et mensurations", onOpenBody)
            HorizontalDivider(modifier = Modifier.padding(vertical = 12.dp))
            MenuRow(Icons.Filled.Favorite, "Profil nutrition", "Objectif du jour en calories et macros", onOpenNutrition)
        }

        // Réglage gardé sur ce téléphone
        DokoCard {
            val beeps by viewModel.beeps.collectAsState(initial = true)
            Row(
                modifier = Modifier.fillMaxWidth().toggleable(value = beeps, role = Role.Switch, onValueChange = viewModel::setBeeps),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Column(modifier = Modifier.weight(1f)) {
                    Text("Bips pendant la séance", style = MaterialTheme.typography.titleMedium)
                    Text("Fin du repos, chrono tempo et voix du coach tapis", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                Switch(checked = beeps, onCheckedChange = null)   // c'est toute la ligne qui réagit
            }
        }

        // Séances faites hors ligne : pas encore de détail ni de réussite (calculés par le serveur à l'envoi)
        if (state.pending.isNotEmpty()) {
            Text("En attente d'envoi (${state.pending.size})", style = MaterialTheme.typography.titleMedium)
        }
        state.pending.forEach { log ->
            DokoCard {
                Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text(log.workoutName, style = MaterialTheme.typography.titleMedium)
                        Text(
                            "${shortDate(log.performedOn)} · ${formatDuration(log.durationSeconds)}",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                    Badge("En attente", MaterialTheme.colorScheme.primary)
                }
            }
        }

        Text("Historique (${state.history.size} séances)", style = MaterialTheme.typography.titleMedium)
        if (state.history.isEmpty()) {
            Text("Aucune séance pour l'instant.", style = MaterialTheme.typography.bodyLarge)
        }
        state.history.forEach { log ->
            DokoCard(modifier = Modifier.clickable { onOpenLog(log.id) }) {
                Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text(log.workout.name, style = MaterialTheme.typography.titleMedium)
                        Text(
                            "${shortDate(log.performedOn)} · ${formatDuration(log.durationSeconds)}",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                    ProgressRing(log.completion)
                }
            }
        }

        // Records (profile.js) : une ligne par exercice déjà fait ; un appui ouvre ses courbes de progression
        Text("Records et progression", style = MaterialTheme.typography.titleMedium)
        if (state.records.isEmpty()) {
            Text("Pas encore de record : termine une séance.", style = MaterialTheme.typography.bodyLarge)
        } else {
            Text(
                "Touche un exercice pour voir sa courbe.",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
            )
            DokoCard {
                state.records.forEachIndexed { index, record ->
                    if (index > 0) HorizontalDivider(modifier = Modifier.padding(vertical = 12.dp))
                    Row(
                        modifier = Modifier.fillMaxWidth().clickable { onOpenProgress(record.exercise.id) },
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text(record.exercise.name, style = MaterialTheme.typography.bodyLarge, modifier = Modifier.weight(1f))
                        Text(
                            formatBest(record.loadKg, record.reps, record.measure),
                            style = MaterialTheme.typography.bodyLarge,
                            fontWeight = FontWeight.Bold,
                        )
                        Text("  ›", style = MaterialTheme.typography.titleMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
            }
        }

        // Plantages et erreurs du back-office notés sur le téléphone, à partager pour les corriger
        OutlinedButton(onClick = onOpenErrors, modifier = Modifier.fillMaxWidth()) { Text("Journal des erreurs") }

        if (state.pending.isNotEmpty() || state.pendingCardio > 0) {
            Text(
                "Attention : si le back-office est injoignable, se déconnecter efface les séances et le cardio en attente.",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.error,
            )
        }
        TextButton(onClick = { viewModel.logout(onDone = onLoggedOut) }) {
            Text("Se déconnecter", color = MaterialTheme.colorScheme.error)
        }
    }
}

// Ligne de menu : toute la ligne est cliquable, le texte tient sur une ligne chacun
@Composable
private fun MenuRow(icon: ImageVector, title: String, subtitle: String, onClick: () -> Unit) {
    Row(
        modifier = Modifier.fillMaxWidth().clickable(onClick = onClick),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(16.dp),
    ) {
        Box(modifier = Modifier.size(40.dp).background(DokoTheme.colors.accent, CircleShape), contentAlignment = Alignment.Center) {
            Icon(icon, contentDescription = null, tint = DokoTheme.colors.onAccent, modifier = Modifier.size(22.dp))
        }
        Column(modifier = Modifier.weight(1f)) {
            Text(title, style = MaterialTheme.typography.titleMedium)
            Text(subtitle, style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        Icon(Icons.AutoMirrored.Filled.KeyboardArrowRight, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
    }
}
