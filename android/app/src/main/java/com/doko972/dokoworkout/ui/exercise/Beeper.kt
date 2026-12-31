package com.doko972.dokoworkout.ui.exercise

import android.media.AudioManager
import android.media.ToneGenerator
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.remember

// Bips du repos et du tempo. Ils suivent le volume « multimédia » et passent par-dessus la musique sans la couper.
class Beeper {
    // null si Android n'a plus de canal audio libre : pas de bip, mais pas de plantage
    private val tone = runCatching { ToneGenerator(AudioManager.STREAM_MUSIC, 80) }.getOrNull()

    fun low() { tone?.startTone(ToneGenerator.TONE_DTMF_1, 100) }    // 3, 2, 1 ; maintien et descente
    fun high() { tone?.startTone(ToneGenerator.TONE_DTMF_D, 150) }   // nouvelle répétition
    fun end() { tone?.startTone(ToneGenerator.TONE_DTMF_D, 500) }    // repos terminé

    fun release() { tone?.release() }
}

// null si les bips sont coupés dans le Profil
@Composable
fun rememberBeeper(enabled: Boolean): Beeper? {
    val beeper = remember(enabled) { if (enabled) Beeper() else null }
    DisposableEffect(beeper) { onDispose { beeper?.release() } }
    return beeper
}
