package com.doko972.dokoworkout.ui.theme

import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Shapes
import androidx.compose.material3.darkColorScheme
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.Font
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontStyle
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.doko972.dokoworkout.R

// Thème sombre « Elenath », repris de son application (css/style.css et nutrition/css/style.css)

// --- Entraînement : violet et vert néon ---
private val Night = Color(0xFF0D1014)          // --bg : fond de page
private val NightCard = Color(0xFF161B21)      // --surface : cartes
private val NightCard2 = Color(0xFF1E252D)     // --surface-2 : fenêtres, zones d'image vides
private val NightLine = Color(0xFF2A323C)      // --line : bordures
private val Ink = Color(0xFFF2F5F7)            // --ink : texte
private val Muted = Color(0xFF8D99A6)          // --muted : texte secondaire
private val Violet = Color(0xFF750ADA)         // --accent : boutons, onglet sélectionné
private val VioletLight = Color(0xFFB07CFF)    // violet éclairci : liens et petits textes, lisible sur fond sombre
private val Neon = Color(0xFF2BFF00)           // --hot : anneaux, courbes, réussite
private val Berry = Color(0xFFEF5D7A)          // --berry : erreurs, suppressions

private val ElenathColorScheme = darkColorScheme(
    primary = VioletLight,
    onPrimary = Night,
    background = Night,
    onBackground = Ink,
    surface = NightCard,
    onSurface = Ink,
    surfaceVariant = NightCard2,
    onSurfaceVariant = Muted,
    surfaceContainer = NightCard,       // barre du bas
    surfaceContainerHigh = NightCard2,  // fenêtres de dialogue
    secondaryContainer = Violet,        // onglet et choix sélectionnés, bandeau hors ligne
    onSecondaryContainer = Ink,
    outline = Muted,                    // bordure des champs
    outlineVariant = NightLine,         // traits de séparation
    error = Berry,
    onError = Night,
)

private val ElenathColors = DokoColors(
    accent = Violet,
    onAccent = Color.White,
    highlight = Neon,
    success = Neon,
    onBadge = Night,
    placeholder = NightCard2,
    cardBorder = NightLine,
    darkTop = NightCard,
    darkBottom = Night,
    onDark = Ink,
)

// --- Nutrition : verts ---
private val Forest = Color(0xFF0F1411)
private val ForestCard = Color(0xFF172019)
private val ForestCard2 = Color(0xFF1F2B22)
private val ForestLine = Color(0xFF2C3A30)
private val ForestInk = Color(0xFFF3F6F1)
private val ForestMuted = Color(0xFF93A396)
private val Leaf = Color(0xFF8ED14F)           // vert feuille
private val LeafDark = Color(0xFF3A5A2A)       // vert feuille foncé : choix sélectionné, fond des barres

private val ElenathNutritionColorScheme = ElenathColorScheme.copy(
    primary = Leaf,
    onPrimary = Forest,
    background = Forest,
    onBackground = ForestInk,
    surface = ForestCard,
    onSurface = ForestInk,
    surfaceVariant = ForestCard2,
    onSurfaceVariant = ForestMuted,
    surfaceContainer = ForestCard,
    surfaceContainerHigh = ForestCard2,
    secondaryContainer = LeafDark,
    onSecondaryContainer = ForestInk,
    outline = ForestMuted,
    outlineVariant = ForestLine,
    onError = Forest,
)

private val ElenathNutritionColors = ElenathColors.copy(
    accent = Leaf,
    onAccent = Forest,
    highlight = Leaf,
    success = Leaf,
    onBadge = Forest,
    placeholder = ForestCard2,
    cardBorder = ForestLine,
)

// --- Police des titres et des grands nombres ; Inter reste celle des textes ---
private val BarlowCondensed = FontFamily(
    Font(R.font.barlow_condensed_extrabold, FontWeight.ExtraBold),
    Font(R.font.barlow_condensed_extrabold_italic, FontWeight.ExtraBold, FontStyle.Italic),
)

// Barlow Condensed est étroite : tailles un peu plus grandes que celles d'Inter
private val ElenathTypography = Typography.copy(
    displayLarge = Typography.displayLarge.copy(fontFamily = BarlowCondensed, fontSize = 80.sp, lineHeight = 80.sp),
    headlineLarge = Typography.headlineLarge.copy(fontFamily = BarlowCondensed, fontSize = 48.sp, lineHeight = 48.sp),
    headlineMedium = Typography.headlineMedium.copy(fontFamily = BarlowCondensed, fontWeight = FontWeight.ExtraBold),
    headlineSmall = Typography.headlineSmall.copy(fontFamily = BarlowCondensed, fontWeight = FontWeight.ExtraBold),
    titleLarge = Typography.titleLarge.copy(
        fontFamily = BarlowCondensed,
        fontWeight = FontWeight.ExtraBold,
        fontStyle = FontStyle.Italic,
        fontSize = 34.sp,
        lineHeight = 36.sp,
    ),
    titleMedium = Typography.titleMedium.copy(fontFamily = BarlowCondensed, fontWeight = FontWeight.ExtraBold, fontSize = 23.sp),
)

private val ElenathShapes = Shapes(
    medium = RoundedCornerShape(12.dp),
    large = RoundedCornerShape(18.dp),
)

val ElenathTheme = AppTheme(ElenathColorScheme, ElenathColors, ElenathTypography, ElenathShapes, uppercaseTitles = true)
val ElenathNutritionTheme = ElenathTheme.copy(colorScheme = ElenathNutritionColorScheme, colors = ElenathNutritionColors)
