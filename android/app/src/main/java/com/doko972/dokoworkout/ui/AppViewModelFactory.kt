package com.doko972.dokoworkout.ui

import androidx.lifecycle.ViewModelProvider.AndroidViewModelFactory.Companion.APPLICATION_KEY
import androidx.lifecycle.viewmodel.CreationExtras
import com.doko972.dokoworkout.DokoApp
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.SessionStore

// Dans une fabrique de ViewModel : donne accès aux objets créés par AppContainer
fun CreationExtras.repository(): Repository = (this[APPLICATION_KEY] as DokoApp).container.repository

// Idem pour la séance en cours
fun CreationExtras.sessionStore(): SessionStore = (this[APPLICATION_KEY] as DokoApp).container.sessionStore
