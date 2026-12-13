package com.doko972.dokoworkout

import android.app.Application
import coil.ImageLoader
import coil.ImageLoaderFactory

// Classe de l'application, créée par Android avant tout écran (déclarée dans AndroidManifest.xml)
class DokoApp : Application(), ImageLoaderFactory {
    val container by lazy { AppContainer(this) }

    // Avant tout écran : un plantage, où qu'il arrive, sera noté dans le journal des erreurs
    override fun onCreate() {
        super.onCreate()
        container.errorLog.catchCrashes()
    }

    // Chargeur d'images de Coil pour toute l'app. Une image déjà vue est reprise du disque
    // sans redemander au serveur : elle s'affiche aussi hors ligne. Sans risque de vieille image :
    // une nouvelle image envoyée dans le back-office a toujours un nouveau nom de fichier.
    override fun newImageLoader(): ImageLoader =
        ImageLoader.Builder(this)
            .respectCacheHeaders(false)
            .build()
}
