package com.doko972.dokoworkout

import com.doko972.dokoworkout.data.ActiveSession
import com.doko972.dokoworkout.data.model.Exercise
import com.doko972.dokoworkout.data.model.ExerciseFeedback
import com.doko972.dokoworkout.data.model.Target
import com.doko972.dokoworkout.data.model.Workout
import com.doko972.dokoworkout.data.model.WorkoutLine
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

// Enchaînement des séries pendant la séance : repos, superset, check décoché, reprise
class ActiveSessionTest {
    private fun line(id: Int, sets: Int, superset: Boolean = false) = WorkoutLine(
        id = id,
        position = id,
        exercise = Exercise(id, "Exercice $id", "libre", "jambes"),
        target = Target(sets, 10, "reps"),
        restSeconds = 60,
        supersetWithNext = superset,
    )

    private fun session(vararg lines: WorkoutLine) = ActiveSession(Workout(1, 1, "Jambes", 1, lines = lines.toList()))

    @Test
    fun without_superset_each_set_is_followed_by_a_rest() {
        val session = session(line(1, 2), line(2, 1))

        assertFalse(session.recordSet(10, null))
        assertNotNull(session.restEndsAt)
        session.endRest()
        assertEquals(0, session.index)

        session.recordSet(10, null)
        session.endRest()
        assertEquals(1, session.index)
        assertTrue(session.recordSet(10, null))   // dernière série : séance finie, pas de repos
        assertNull(session.restEndsAt)
    }

    @Test
    fun a_superset_alternates_and_rests_after_each_round() {
        val session = session(line(1, 2, superset = true), line(2, 2), line(3, 1))
        val visited = mutableListOf<Int>()
        do {
            visited += session.index
            val finished = session.recordSet(10, null)
            // Repos seulement après le 2e exercice du superset
            if (!finished) assertEquals(visited.last() == 1, session.restEndsAt != null)
            if (session.restEndsAt != null) session.endRest()
        } while (!finished)

        assertEquals(listOf(0, 1, 0, 1, 2), visited)
    }

    @Test
    fun a_superset_with_uneven_sets_finishes_the_longest_exercise() {
        val session = session(line(1, 1, superset = true), line(2, 3))
        val visited = mutableListOf<Int>()
        do {
            visited += session.index
            val finished = session.recordSet(10, null)
            if (session.restEndsAt != null) session.endRest()
        } while (!finished)

        assertEquals(listOf(0, 1, 1, 1), visited)
    }

    @Test
    fun superset_on_the_last_line_is_ignored() {
        val session = session(line(1, 2, superset = true))

        assertFalse(session.recordSet(10, null))
        assertNotNull(session.restEndsAt)
        session.endRest()
        assertTrue(session.recordSet(10, null))
    }

    @Test
    fun undoing_a_set_removes_it_and_stops_the_rest() {
        val session = session(line(1, 2), line(2, 1))
        session.recordSet(10, null)
        session.recordSet(8, null)

        assertEquals(8, session.undoSet()?.repsDone)
        assertNull(session.restEndsAt)
        assertEquals(0, session.index)
        assertEquals(1, session.sets.size)
        session.recordSet(9, null)
        assertEquals(listOf(1, 2), session.sets.map { it.setNumber })
    }

    @Test
    fun a_restored_session_continues_where_it_stopped() {
        val session = session(line(1, 1, superset = true), line(2, 1), line(3, 1))
        session.recordSet(10, null)
        session.recordSet(10, null)

        val restored = ActiveSession(session.workout).apply { restore(session.snapshot()) }
        restored.endRest()
        assertEquals(2, restored.index)
    }

    @Test
    fun both_exercises_of_a_superset_are_rated_once_done() {
        val session = session(line(1, 1, superset = true), line(2, 1), line(3, 1))
        session.recordSet(10, null)
        session.recordSet(10, null)
        assertEquals(listOf(1, 2), session.linesToRate.map { it.exercise.id })

        session.rate(ExerciseFeedback(1, feeling = "facile"))
        session.rate(ExerciseFeedback(1, feeling = "facile", rir = 3))
        assertEquals(listOf(ExerciseFeedback(1, "facile", 3)), session.snapshot().feedback)
        session.rate(ExerciseFeedback(1))   // tout effacé
        assertTrue(session.feedback.isEmpty())
    }
}
