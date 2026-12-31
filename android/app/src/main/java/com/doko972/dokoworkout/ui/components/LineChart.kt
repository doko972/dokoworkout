package com.doko972.dokoworkout.ui.components

import androidx.compose.foundation.Canvas
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.material3.MaterialTheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.StrokeJoin
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.text.drawText
import androidx.compose.ui.text.rememberTextMeasurer
import androidx.compose.ui.unit.dp
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.shortDate
import com.doko972.dokoworkout.ui.theme.DokoTheme

// Courbe simple dessinée à la main (pas de bibliothèque) : une valeur par date, de la plus ancienne
// à la plus récente. Ligne de la couleur d'highlight, points de la couleur du texte, la valeur la plus basse et la plus haute à gauche,
// la première et la dernière date en bas. unit : " kg", " cm", "" ...
@Composable
fun LineChart(values: List<Double>, dates: List<String>, unit: String, modifier: Modifier = Modifier) {
    val textMeasurer = rememberTextMeasurer()
    // Couleurs lues ici : le bloc de dessin du Canvas n'est pas @Composable, il ne peut pas lire le thème
    val highlight = DokoTheme.colors.highlight
    val pointColor = MaterialTheme.colorScheme.onSurface
    val muted = MaterialTheme.colorScheme.onSurfaceVariant
    val labelStyle = MaterialTheme.typography.bodySmall.copy(color = muted)

    Canvas(modifier = modifier.fillMaxWidth().height(180.dp)) {
        if (values.isEmpty()) return@Canvas
        val min = values.min()
        val max = values.max()

        // Zone de la courbe : marge à gauche pour les valeurs, en bas pour les dates
        val left = 56.dp.toPx()
        val right = size.width - 8.dp.toPx()
        val top = 12.dp.toPx()
        val bottom = size.height - 24.dp.toPx()

        // Un seul point : au milieu. Toutes les valeurs égales : ligne au milieu de la hauteur.
        fun x(i: Int) = if (values.size == 1) (left + right) / 2 else left + (right - left) * i / (values.size - 1)
        fun y(v: Double) = if (max == min) (top + bottom) / 2 else (bottom - (bottom - top) * ((v - min) / (max - min))).toFloat()

        // Lignes repères de la valeur la plus haute et la plus basse, avec leur valeur
        listOf(max, min).distinct().forEach { v ->
            drawLine(muted.copy(alpha = 0.25f), Offset(left, y(v)), Offset(right, y(v)), strokeWidth = 1.dp.toPx())
            val label = textMeasurer.measure("${formatNumber(v)}$unit", labelStyle)
            drawText(label, topLeft = Offset(0f, y(v) - label.size.height / 2))
        }

        // Surface très pâle sous la courbe, puis la courbe
        val points = values.mapIndexed { i, v -> Offset(x(i), y(v)) }
        if (points.size > 1) {
            val line = Path().apply {
                moveTo(points.first().x, points.first().y)
                points.drop(1).forEach { lineTo(it.x, it.y) }
            }
            val area = Path().apply {
                addPath(line)
                lineTo(points.last().x, bottom)
                lineTo(points.first().x, bottom)
                close()
            }
            drawPath(area, highlight.copy(alpha = 0.15f))
            drawPath(line, highlight, style = Stroke(width = 3.dp.toPx(), cap = StrokeCap.Round, join = StrokeJoin.Round))
        }
        points.forEachIndexed { i, point ->
            // Le dernier point (la séance la plus récente) un peu plus gros
            drawCircle(pointColor, radius = (if (i == points.lastIndex) 5f else 3.5f).dp.toPx(), center = point)
        }

        // Première et dernière date sous la courbe
        val first = textMeasurer.measure(shortDate(dates.first()), labelStyle)
        drawText(first, topLeft = Offset((x(0) - first.size.width / 2).coerceAtLeast(left - 8.dp.toPx()), bottom + 6.dp.toPx()))
        if (dates.size > 1) {
            val last = textMeasurer.measure(shortDate(dates.last()), labelStyle)
            drawText(last, topLeft = Offset(minOf(x(dates.lastIndex) - last.size.width / 2, size.width - last.size.width), bottom + 6.dp.toPx()))
        }
    }
}
