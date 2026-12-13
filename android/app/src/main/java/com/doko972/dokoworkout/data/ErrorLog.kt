package com.doko972.dokoworkout.data

import android.content.Context
import android.os.Build
import com.doko972.dokoworkout.BuildConfig
import kotlinx.serialization.Serializable
import kotlinx.serialization.builtins.ListSerializer
import kotlinx.serialization.json.Json
import java.io.File

// Une erreur notée dans le journal
@Serializable
data class ErrorEntry(
    val time: Long,          // heure en millisecondes
    val kind: String,        // "plantage" ou "serveur"
    val title: String,       // ex. "NullPointerException" ou "500 GET /api/workouts/next"
    val detail: String,      // détail technique : pile d'appels, ou réponse du serveur
    val screen: String?,     // écran affiché à ce moment-là (route de navigation)
    val app: String,         // version de l'app, d'Android et modèle du téléphone
)

// Journal des erreurs, gardé sur le téléphone dans files/error-log.json (les 30 plus récentes).
// Il note les plantages (avant que l'app se ferme) et les erreurs renvoyées par le back-office.
class ErrorLog(context: Context, private val json: Json) {
    private val file = File(context.filesDir, "error-log.json")
    private val serializer = ListSerializer(ErrorEntry.serializer())
    private val noticeFile = File(context.filesDir, "crash-notice")   // présent = plantage pas encore signalé
    private val lock = Any()   // une seule écriture à la fois (réseau et plantage arrivent sur des fils différents)

    // Écran affiché, mis à jour par DokoNavHost. @Volatile : lu depuis d'autres fils
    @Volatile var screen: String? = null

    private val app = "App ${BuildConfig.VERSION_NAME} · Android ${Build.VERSION.RELEASE} · ${Build.MANUFACTURER} ${Build.MODEL}"

    // À appeler une fois au lancement (DokoApp) : toute exception non rattrapée est notée,
    // puis Android ferme l'app comme d'habitude (gestionnaire d'origine)
    fun catchCrashes() {
        val androidHandler = Thread.getDefaultUncaughtExceptionHandler()
        Thread.setDefaultUncaughtExceptionHandler { thread, error ->
            runCatching {
                add("plantage", error.javaClass.simpleName + (error.message?.let { " : $it" } ?: ""), error.stackTraceToString())
                noticeFile.createNewFile()   // l'Accueil le signalera à la prochaine ouverture
            }
            androidHandler?.uncaughtException(thread, error)
        }
    }

    // Réponse en erreur du back-office (400 et plus), ex. "500 GET /api/workouts/next"
    fun serverError(code: Int, method: String, path: String, body: String) {
        add("serveur", "$code $method $path", body)
    }

    // Erreurs notées, la plus récente en premier (fichier de quelques dizaines de Ko : lecture directe)
    fun all(): List<ErrorEntry> = synchronized(lock) { read() }

    fun clear(): Unit = synchronized(lock) {
        file.delete()
        noticeFile.delete()
        Unit
    }

    // Vrai si l'app a planté depuis la dernière fois que l'utilisateur l'a vu
    val crashNotice: Boolean get() = noticeFile.exists()

    fun dismissCrashNotice() {
        noticeFile.delete()
    }

    // Écrit tout de suite (pas en arrière-plan) : après un plantage, l'app est fermée juste après
    private fun add(kind: String, title: String, detail: String): Unit = synchronized(lock) {
        val entry = ErrorEntry(System.currentTimeMillis(), kind, title.take(200), detail.take(MAX_DETAIL), screen, app)
        val entries = (listOf(entry) + read()).take(MAX_ENTRIES)   // la plus récente en premier
        val tmp = File(file.parentFile, "error-log.tmp")
        tmp.writeText(json.encodeToString(serializer, entries))
        tmp.renameTo(file)
        Unit
    }

    private fun read(): List<ErrorEntry> =
        if (!file.exists()) emptyList() else runCatching { json.decodeFromString(serializer, file.readText()) }.getOrDefault(emptyList())

    private companion object {
        const val MAX_ENTRIES = 30
        const val MAX_DETAIL = 4000   // caractères : assez pour le début de la pile d'appels
    }
}
