package com.doko972.dokoworkout.ui.cardio

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.SavedStateHandle
import androidx.lifecycle.ViewModel
import androidx.lifecycle.createSavedStateHandle
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.CardioProtocol
import com.doko972.dokoworkout.data.model.NewCardioLog
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch
import java.time.LocalDate
import java.util.UUID

// Protocole en cours. Le chrono vit ici : une rotation de l'écran ne le remet pas à zéro.
class CardioRunViewModel(savedStateHandle: SavedStateHandle, private val repository: Repository) : ViewModel() {
    private val key: String = checkNotNull(savedStateHandle["protocol"])
    val beeps = repository.beeps   // réglage du Profil

    var protocol by mutableStateOf<CardioProtocol?>(null)
        private set
    var loadError by mutableStateOf<String?>(null)
        private set

    var second by mutableIntStateOf(0)   // secondes faites, pauses non comprises
        private set
    var running by mutableStateOf(false)
        private set
    var finished by mutableStateOf(false)
        private set
    private var startedAt = 0L           // heure de départ, décalée après chaque pause
    var announcedPhase = -1              // dernière phase annoncée : une pause ne la fait pas répéter

    var sending by mutableStateOf(false)
        private set
    var saveError by mutableStateOf<String?>(null)
        private set
    var savedOffline by mutableStateOf(false)
        private set

    // Créé une seule fois : « Réessayer » renvoie le même protocole, jamais une copie
    private val clientId = UUID.randomUUID().toString()

    init {
        load()
    }

    fun load() {
        loadError = null
        viewModelScope.launch {
            try {
                protocol = repository.cardio().protocols.first { it.key == key }
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                loadError = e.toUserMessage()
            }
        }
    }

    fun resume() {
        startedAt = System.currentTimeMillis() - second * 1000L
        running = true
    }

    fun pause() {
        running = false
    }

    // Appelé plusieurs fois par seconde pendant que le chrono tourne. Calculé depuis l'heure de départ : aucun retard ne s'accumule.
    fun tick() {
        val total = protocol?.seconds ?: return
        second = ((System.currentTimeMillis() - startedAt) / 1000).toInt().coerceIn(0, total)
    }

    // Fin du protocole, ou arrêt avant la fin : les secondes faites sont enregistrées
    fun finish() {
        running = false
        finished = true
        save()
    }

    fun save() {
        sending = true
        saveError = null
        viewModelScope.launch {
            try {
                val sent = repository.saveCardio(NewCardioLog(clientId, key, LocalDate.now().toString(), second))
                savedOffline = !sent
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                saveError = e.toUserMessage()
            } finally {
                sending = false
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { CardioRunViewModel(createSavedStateHandle(), repository()) } }
    }
}
