package com.doko972.dokoworkout.ui.exercise

import android.app.PictureInPictureParams
import android.content.Context
import android.content.ContextWrapper
import android.content.pm.PackageManager
import android.os.Build
import android.util.Rational
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.core.app.PictureInPictureModeChangedInfo
import androidx.core.util.Consumer
import androidx.compose.ui.platform.LocalContext
import com.doko972.dokoworkout.MainActivity

// Mini-fenêtre « à la YouTube » (Picture-in-Picture) pendant une séance

// Réglages de la mini-fenêtre : carrée ; autoEnter = s'ouvre toute seule quand on quitte l'app (Android 12 et plus)
fun pipParams(autoEnter: Boolean): PictureInPictureParams =
    PictureInPictureParams.Builder()
        .setAspectRatio(Rational(1, 1))
        .apply { if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) setAutoEnterEnabled(autoEnter) }
        .build()

// Le téléphone sait-il afficher une mini-fenêtre ? (certains appareils ne le proposent pas)
fun Context.supportsPip(): Boolean = packageManager.hasSystemFeature(PackageManager.FEATURE_PICTURE_IN_PICTURE)

// À appeler dans un écran : tant qu'il est affiché, quitter l'app ouvre la mini-fenêtre.
// En quittant l'écran, on revient au comportement normal (l'app se ferme sans mini-fenêtre).
@Composable
fun PictureInPictureOnLeave() {
    val activity = LocalContext.current.findMainActivity() ?: return
    if (!activity.supportsPip()) return
    DisposableEffect(activity) {
        activity.pipOnLeave = true
        activity.setPictureInPictureParams(pipParams(autoEnter = true))
        onDispose {
            activity.pipOnLeave = false
            activity.setPictureInPictureParams(pipParams(autoEnter = false))
        }
    }
}

// Vrai pendant que l'app est affichée en mini-fenêtre ; l'écran se redessine à l'entrée et à la sortie
@Composable
fun rememberIsInPip(): Boolean {
    val activity = LocalContext.current.findMainActivity() ?: return false
    var inPip by remember { mutableStateOf(activity.isInPictureInPictureMode) }
    DisposableEffect(activity) {
        val listener = Consumer<PictureInPictureModeChangedInfo> { inPip = it.isInPictureInPictureMode }
        activity.addOnPictureInPictureModeChangedListener(listener)
        onDispose { activity.removeOnPictureInPictureModeChangedListener(listener) }
    }
    return inPip
}

// Remonte du contexte Compose jusqu'à l'activité
private fun Context.findMainActivity(): MainActivity? = when (this) {
    is MainActivity -> this
    is ContextWrapper -> baseContext.findMainActivity()
    else -> null
}
