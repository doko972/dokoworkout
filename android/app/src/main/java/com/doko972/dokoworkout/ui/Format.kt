package com.doko972.dokoworkout.ui

import java.time.LocalDate
import java.time.format.DateTimeFormatter
import java.util.Locale

// Mises en forme partagées par les écrans (équivalent de format.js dans la maquette)

private val todayFormat = DateTimeFormatter.ofPattern("EEEE d MMMM", Locale.FRENCH)
private val shortDateFormat = DateTimeFormatter.ofPattern("d MMM", Locale.FRENCH)

// "jeudi 11 décembre"
fun todayText(): String = LocalDate.now().format(todayFormat)

// "2026-12-04" -> "4 déc."
fun shortDate(isoDate: String): String = LocalDate.parse(isoDate).format(shortDateFormat)
