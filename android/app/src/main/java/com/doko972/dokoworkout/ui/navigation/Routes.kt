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

    fun workout(workoutId: Int) = "workout/$workoutId"
}
