package com.doko972.dokoworkout

import com.doko972.dokoworkout.data.model.CardioPhase
import com.doko972.dokoworkout.ui.cardio.CardioPosition
import com.doko972.dokoworkout.ui.cardio.cardioPositionAt
import com.doko972.dokoworkout.ui.cardio.formatPhase
import com.doko972.dokoworkout.ui.cardio.speakPhase
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

// Coach tapis : phase en cours et texte des annonces
class CardioTimerTest {
    private val phases = listOf(CardioPhase(180, speed = 3.5, slope = 1), CardioPhase(60, speed = 5.0, slope = 2), CardioPhase(30, label = "Repos"))

    @Test
    fun `la phase change pile a la fin de la precedente`() {
        assertEquals(CardioPosition(0, 180, 270), cardioPositionAt(phases, 0))
        assertEquals(CardioPosition(0, 1, 91), cardioPositionAt(phases, 179))
        assertEquals(CardioPosition(1, 60, 90), cardioPositionAt(phases, 180))
        assertEquals(CardioPosition(2, 1, 1), cardioPositionAt(phases, 269))
        assertNull(cardioPositionAt(phases, 270))
    }

    @Test
    fun `l annonce donne la vitesse et la pente ou le mouvement`() {
        assertEquals("Phase 1 : 3,5 kilomètres heure, pente 1 pour cent", speakPhase(0, phases[0]))
        assertEquals("5 km/h · pente 2 %", formatPhase(phases[1]))
        assertEquals("Phase 3 : Repos", speakPhase(2, phases[2]))
    }
}
