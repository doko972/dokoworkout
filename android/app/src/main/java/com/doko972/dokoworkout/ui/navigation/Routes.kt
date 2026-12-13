package com.doko972.dokoworkout.ui.navigation

// Adresses des écrans, comme les routes hash de la maquette (#/seance/3 -> "workout/3")
object Routes {
    const val LOGIN = "login"
    const val REGISTER = "register"
    const val CHOOSE_PROGRAM = "choose-program"
    const val MAXES = "maxes"
    const val HOME = "home"
    const val SKILLS = "skills"
    const val PROFILE = "profile"
    const val WORKOUT = "workout/{workoutId}"
    const val EXERCISE = "workout/{workoutId}/run"      // exercice en cours, plein écran
    const val SUMMARY = "workout/{workoutId}/summary"   // fin de séance
    const val HISTORY_DETAIL = "history/{logId}"
    const val ERRORS = "errors"                         // journal des erreurs (depuis Profil ou Accueil)

    fun workout(workoutId: Int) = "workout/$workoutId"
    fun exercise(workoutId: Int) = "workout/$workoutId/run"
    fun summary(workoutId: Int) = "workout/$workoutId/summary"
    fun historyDetail(logId: Int) = "history/$logId"
}
