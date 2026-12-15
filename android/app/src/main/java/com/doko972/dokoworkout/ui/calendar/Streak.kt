package com.doko972.dokoworkout.ui.calendar

import java.time.DayOfWeek
import java.time.LocalDate

// Régularité : une semaine (du lundi au dimanche) est « tenue » quand l'objectif de séances est atteint.
// thisWeek : séances de la semaine en cours ; current : semaines tenues d'affilée jusqu'à maintenant ;
// best : la plus longue série. La semaine en cours ne casse pas la série tant qu'elle n'est pas finie.
data class WeekStats(val thisWeek: Int, val current: Int, val best: Int)

fun weekStats(days: Set<LocalDate>, goal: Int, today: LocalDate = LocalDate.now()): WeekStats {
    // Nombre de jours entraînés par semaine, rangés sous la date du lundi
    val perWeek = days.groupingBy { it.with(DayOfWeek.MONDAY) }.eachCount()
    fun kept(monday: LocalDate) = (perWeek[monday] ?: 0) >= goal

    val thisMonday = today.with(DayOfWeek.MONDAY)

    // Série actuelle : depuis cette semaine si elle est déjà tenue, sinon depuis la semaine dernière
    var week = if (kept(thisMonday)) thisMonday else thisMonday.minusWeeks(1)
    var current = 0
    while (kept(week)) {
        current++
        week = week.minusWeeks(1)
    }

    // Meilleure série : toutes les semaines, de la première entraînée à celle-ci
    var best = 0
    var run = 0
    var monday = perWeek.keys.minOrNull() ?: thisMonday
    while (!monday.isAfter(thisMonday)) {
        run = if (kept(monday)) run + 1 else 0
        best = maxOf(best, run)
        monday = monday.plusWeeks(1)
    }

    return WeekStats(perWeek[thisMonday] ?: 0, current, maxOf(best, current))
}
