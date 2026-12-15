package com.doko972.dokoworkout.ui.exercise

import android.app.PendingIntent
import android.app.PictureInPictureParams
import android.app.RemoteAction
import android.content.BroadcastReceiver
import android.content.Context
import android.content.ContextWrapper
import android.content.Intent
import android.content.IntentFilter
import android.content.pm.PackageManager
import android.graphics.drawable.Icon
import android.os.Build
import android.util.Rational
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberUpdatedState
import androidx.compose.runtime.setValue
import androidx.compose.ui.platform.LocalContext
import androidx.core.app.PictureInPictureModeChangedInfo
import androidx.core.content.ContextCompat
import androidx.core.util.Consumer
import com.doko972.dokoworkout.MainActivity
import com.doko972.dokoworkout.R

// Mini-fenêtre « à la YouTube » (Picture-in-Picture) pendant une séance

// Messages envoyés par les boutons de la mini-fenêtre à l'app
private const val ACTION_ADD_REST = "com.doko972.dokoworkout.PIP_ADD_REST"
private const val ACTION_END_REST = "com.doko972.dokoworkout.PIP_END_REST"

// Réglages de la mini-fenêtre : 16:9 comme YouTube (en carré, le Honor n'affichait pas ses boutons) ; autoEnter = s'ouvre toute seule quand on quitte l'app (Android 12 et plus) ;
// actions = boutons affichés par Android quand on touche la fenêtre
fun pipParams(autoEnter: Boolean, actions: List<RemoteAction> = emptyList()): PictureInPictureParams =
    PictureInPictureParams.Builder()
        .setAspectRatio(Rational(16, 9))
        .setActions(actions)
        .apply { if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) setAutoEnterEnabled(autoEnter) }
        .build()

// Le téléphone sait-il afficher une mini-fenêtre ? (certains appareils ne le proposent pas)
fun Context.supportsPip(): Boolean = packageManager.hasSystemFeature(PackageManager.FEATURE_PICTURE_IN_PICTURE)

// À appeler dans un écran : tant qu'il est affiché, quitter l'app ouvre la mini-fenêtre.
// Pendant le repos, la fenêtre propose « +15 s » et « Passer ».
// En quittant l'écran, on revient au comportement normal (l'app se ferme sans mini-fenêtre).
@Composable
fun PictureInPictureOnLeave(resting: Boolean, onAddRest: () -> Unit, onEndRest: () -> Unit) {
    val activity = LocalContext.current.findMainActivity() ?: return
    if (!activity.supportsPip()) return
    val currentOnAddRest by rememberUpdatedState(onAddRest)
    val currentOnEndRest by rememberUpdatedState(onEndRest)

    // Écoute les appuis sur les boutons de la mini-fenêtre (messages réservés à l'app : NOT_EXPORTED)
    DisposableEffect(activity) {
        val receiver = object : BroadcastReceiver() {
            override fun onReceive(context: Context, intent: Intent) {
                when (intent.action) {
                    ACTION_ADD_REST -> currentOnAddRest()
                    ACTION_END_REST -> currentOnEndRest()
                }
            }
        }
        val filter = IntentFilter().apply {
            addAction(ACTION_ADD_REST)
            addAction(ACTION_END_REST)
        }
        ContextCompat.registerReceiver(activity, receiver, filter, ContextCompat.RECEIVER_NOT_EXPORTED)
        onDispose {
            activity.unregisterReceiver(receiver)
            activity.pipParamsOnLeave = null
            activity.setPictureInPictureParams(pipParams(autoEnter = false))
        }
    }

    // Réglages mis à jour au début et à la fin de chaque repos : boutons seulement pendant le repos
    LaunchedEffect(activity, resting) {
        val params = pipParams(autoEnter = true, actions = if (resting) restActions(activity) else emptyList())
        activity.pipParamsOnLeave = params
        activity.setPictureInPictureParams(params)
    }
}

// Bouton « Réduire » : ouvre la mini-fenêtre sans quitter l'app. null si le téléphone ne la propose pas.
@Composable
fun rememberEnterPip(): (() -> Unit)? {
    val activity = LocalContext.current.findMainActivity() ?: return null
    if (!activity.supportsPip()) return null
    return {
        activity.pipParamsOnLeave?.let { runCatching { activity.enterPictureInPictureMode(it) } }   // refusé si l'option est coupée dans les réglages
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

// Les deux boutons du repos : chacun envoie son message à l'app (PendingIntent)
private fun restActions(context: Context): List<RemoteAction> = listOf(
    remoteAction(context, R.drawable.ic_pip_add, "+$EXTRA_REST_SECONDS s", ACTION_ADD_REST, requestCode = 1),
    remoteAction(context, R.drawable.ic_pip_skip, "Passer", ACTION_END_REST, requestCode = 2),
)

private fun remoteAction(context: Context, icon: Int, title: String, action: String, requestCode: Int): RemoteAction {
    val intent = Intent(action).setPackage(context.packageName)
    val pending = PendingIntent.getBroadcast(context, requestCode, intent, PendingIntent.FLAG_IMMUTABLE)
    return RemoteAction(Icon.createWithResource(context, icon), title, title, pending)
}

// Remonte du contexte Compose jusqu'à l'activité
private fun Context.findMainActivity(): MainActivity? = when (this) {
    is MainActivity -> this
    is ContextWrapper -> baseContext.findMainActivity()
    else -> null
}
