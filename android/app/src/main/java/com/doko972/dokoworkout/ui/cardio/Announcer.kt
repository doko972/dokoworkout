package com.doko972.dokoworkout.ui.cardio

import android.content.Context
import android.speech.tts.TextToSpeech
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.platform.LocalContext
import java.util.Locale

// Voix du téléphone (synthèse vocale d'Android), en français.
// Sans voix française installée, elle reste muette : les bips, la vibration et l'écran suffisent.
class Announcer(context: Context) {
    private var ready = false
    private lateinit var speech: TextToSpeech

    init {
        // Android prépare la voix en arrière-plan et prévient quand elle est prête
        speech = TextToSpeech(context.applicationContext) { status ->
            ready = status == TextToSpeech.SUCCESS && speech.setLanguage(Locale.FRENCH) >= TextToSpeech.LANG_AVAILABLE
        }
    }

    // QUEUE_FLUSH : une nouvelle annonce remplace celle en cours
    fun say(text: String) {
        if (ready) speech.speak(text, TextToSpeech.QUEUE_FLUSH, null, null)
    }

    fun release() = speech.shutdown()
}

// null si les bips et annonces sont coupés dans le Profil
@Composable
fun rememberAnnouncer(enabled: Boolean): Announcer? {
    val context = LocalContext.current
    val announcer = remember(enabled) { if (enabled) Announcer(context) else null }
    DisposableEffect(announcer) { onDispose { announcer?.release() } }
    return announcer
}
