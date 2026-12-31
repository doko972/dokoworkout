package com.doko972.dokoworkout

import com.doko972.dokoworkout.ui.exercise.TempoStep
import com.doko972.dokoworkout.ui.exercise.parseTempo
import com.doko972.dokoworkout.ui.exercise.tempoAt
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

class TempoTest {
    @Test
    fun the_tempo_is_read_from_the_note() {
        assertEquals(listOf(2, 1, 3), parseTempo("Tempo 2–1–3 ; alléger si nécessaire."))
        assertEquals(listOf(3, 0, 1), parseTempo("Dos droit, tempo 3-0-1"))
        assertNull(parseTempo("Maintien 2 s."))
        assertNull(parseTempo("Garder 2–3 RIR."))
        assertNull(parseTempo(null))
    }

    @Test
    fun a_repetition_goes_up_holds_then_goes_down() {
        val steps = (0..6).map { tempoAt(listOf(2, 1, 3), it) }

        assertEquals(TempoStep(1, "Montée", 2), steps[0])
        assertEquals(TempoStep(1, "Maintien", 1), steps[2])
        assertEquals(TempoStep(1, "Descente", 3), steps[3])
        assertEquals(TempoStep(1, "Descente", 1), steps[5])
        assertEquals(TempoStep(2, "Montée", 2), steps[6])
    }

    @Test
    fun a_phase_of_zero_second_is_skipped() {
        assertEquals("Descente", tempoAt(listOf(3, 0, 1), 3).phase)
        assertEquals("Maintien", tempoAt(listOf(0, 2, 2), 0).phase)
    }
}
