package com.doko972.dokoworkout

import android.app.Application

// Classe de l'application, créée par Android avant tout écran (déclarée dans AndroidManifest.xml)
class DokoApp : Application() {
    val container by lazy { AppContainer(this) }
}
